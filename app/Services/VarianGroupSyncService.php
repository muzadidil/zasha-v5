<?php

namespace App\Services;

use App\Models\JastipProduk;
use App\Models\JastipProdukVarian;
use App\Models\JastipProdukVarianGroup;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Sync (upsert) grup varian + varian sebuah produk jastip dari payload
 * terstruktur. Extract dari `ProdukApiController::upsertVarianGroups()`
 * (case-16, 20 Agustus 2026) — sebelumnya logic ini CUMA ada di situ,
 * dipakai ulang oleh importer Excel varian (`JastipProdukVarianSheetImport`)
 * supaya tidak ada implementasi KETIGA yang independen. Riwayat: bug harga
 * varian minus (sub-tugas 3.13) akar masalahnya persis 2 implementasi drift
 * beda perilaku — lihat docs/solution_and_problem/case-3-detail-produk.md.
 *
 * SENGAJA TIDAK dipakai `ProdukController::syncVarianGroups()` (web) —
 * kontrak inputnya BEDA (replace-all, `tambah_harga` mentah dari form,
 * tanpa upload foto per varian) dari upsert+harga-absolut di sini.
 * Menyatukan keduanya butuh ubah kontrak form web (di luar scope case-16),
 * jadi dibiarkan terpisah — divergence pre-existing, bukan yang baru
 * ditambah oleh perubahan ini.
 *
 * Strategy UPSERT (match by id, dikirim dari luar lewat `$groupData['id']`
 * / `$varianData['id']`) — varian existing di grup yang tidak muncul di
 * payload SELALU dihapus (grup "ditimpa" persis isi baru, foto fisik ikut
 * dihapus). Grup existing yang id-nya TIDAK muncul di payload dihapus HANYA
 * kalau `$deleteUnlistedGroups` true — form/API kirim SELURUH pohon varian
 * tiap submit (true, default, perilaku asli tidak berubah), sedangkan
 * import Excel varian cuma kirim grup yang disebut di sheet itu (false,
 * grup lain milik produk yang sama tetap dipertahankan).
 */
class VarianGroupSyncService
{
    public function __construct(private readonly ProdukImageService $imageService)
    {
    }

    /**
     * @param  array<int, array<string, mixed>>  $groupsInput
     * @param  (Closure(int $groupIdx, int $varianIdx): ?UploadedFile)|null  $fotoResolver
     */
    public function sync(
        JastipProduk $produk,
        array $groupsInput,
        ?Closure $fotoResolver = null,
        bool $deleteUnlistedGroups = true,
    ): void {
        $hargaDasarProduk = (float) $produk->harga;

        DB::transaction(function () use ($produk, $groupsInput, $hargaDasarProduk, $fotoResolver, $deleteUnlistedGroups) {
            $groupIdsDipakai = [];

            foreach (array_values($groupsInput) as $groupIdx => $groupData) {
                if (! is_array($groupData)) {
                    continue;
                }

                $namaGroup = trim((string) ($groupData['nama'] ?? ''));
                $variansInput = is_array($groupData['varians'] ?? null) ? $groupData['varians'] : [];

                if ($namaGroup === '' || empty($variansInput)) {
                    // Grup tanpa nama atau tanpa varian di-skip — bukan error
                    // keras, biar caller bisa nyicil isi tanpa gagal submit.
                    continue;
                }

                $groupId = isset($groupData['id']) ? (int) $groupData['id'] : null;
                $existingGroup = $groupId
                    ? $produk->varianGroups()->whereKey($groupId)->first()
                    : null;

                // 'tambahan' kalau tidak dikirim/tidak valid — default aman
                // untuk grup baru (BUKAN "ganti" yang jadi biang minus besar
                // kalau harga varian kecil).
                $tipeHarga = in_array($groupData['tipe_harga'] ?? null, ['ganti', 'tambahan'], true)
                    ? $groupData['tipe_harga']
                    : 'tambahan';

                $groupAttrs = [
                    'jastip_produk_id' => $produk->id,
                    'nama'             => $namaGroup,
                    'wajib'            => ! empty($groupData['wajib']),
                    'maks_pilih'       => max(1, (int) ($groupData['maks_pilih'] ?? 1)),
                    'tipe_harga'       => $tipeHarga,
                    'urutan'           => $groupIdx,
                ];

                if ($existingGroup) {
                    $existingGroup->update($groupAttrs);
                    $group = $existingGroup;
                } else {
                    $group = JastipProdukVarianGroup::create($groupAttrs);
                }

                $groupIdsDipakai[] = $group->id;
                $varianIdsDipakai = [];

                foreach (array_values($variansInput) as $varianIdx => $varianData) {
                    if (! is_array($varianData)) {
                        continue;
                    }

                    $namaVarian = trim((string) ($varianData['nama'] ?? ''));
                    if ($namaVarian === '' || ! isset($varianData['harga'])) {
                        continue;
                    }

                    $hargaVarian = (float) $varianData['harga'];
                    // 'ganti': harga varian MENGGANTIKAN harga dasar (grup
                    // ukuran). 'tambahan': harga varian DITAMBAHKAN ke harga
                    // dasar (grup topping/addon, boleh 0 = gratis) — sengaja
                    // TIDAK dikurangi hargaDasarProduk (akar bug lama).
                    $tambahHarga = $tipeHarga === 'ganti'
                        ? $hargaVarian - $hargaDasarProduk
                        : $hargaVarian;

                    $varianId = isset($varianData['id']) ? (int) $varianData['id'] : null;
                    $existingVarian = $varianId
                        ? $group->varians()->whereKey($varianId)->first()
                        : null;

                    $fotoFile = $fotoResolver ? $fotoResolver($groupIdx, $varianIdx) : null;
                    $fotoPath = $existingVarian?->foto;
                    if ($fotoFile) {
                        $fotoPath = $this->imageService->store($fotoFile, $existingVarian?->foto);
                    }

                    // Sub-opsi: array of string "nama" atau "nama=harga"
                    // (harga opsional) atau object {nama, harga}. Disimpan
                    // [{nama, harga}], sanitasi di JastipProdukVarian::sanitizeSubopsi.
                    $subopsi = JastipProdukVarian::sanitizeSubopsi($varianData['subopsi'] ?? null);

                    $varianAttrs = [
                        'group_id'     => $group->id,
                        'nama'         => $namaVarian,
                        'harga'        => $hargaVarian,
                        'tambah_harga' => $tambahHarga,
                        'foto'         => $fotoPath,
                        'subopsi'      => $subopsi,
                        'urutan'       => $varianIdx,
                    ];

                    if ($existingVarian) {
                        $existingVarian->update($varianAttrs);
                        $varian = $existingVarian;
                    } else {
                        $varian = JastipProdukVarian::create($varianAttrs);
                    }

                    $varianIdsDipakai[] = $varian->id;
                }

                // Varian existing grup ini yang TIDAK ada di payload → hapus
                // (file foto fisik ikut dihapus). SELALU jalan — ini yang
                // bikin grup "ditimpa" persis isi baru.
                $variansToDelete = $group->varians()->whereNotIn('id', $varianIdsDipakai)->get();
                foreach ($variansToDelete as $v) {
                    if ($v->foto) {
                        Storage::disk('public')->delete($v->foto);
                    }
                    $v->delete();
                }
            }

            if (! $deleteUnlistedGroups) {
                return;
            }

            // Grup produk ini yang TIDAK ada di payload → hapus (cascade
            // varians di dalamnya, termasuk foto fisiknya). Hanya jalan
            // kalau caller kirim SELURUH pohon varian tiap submit (form/API).
            $groupsToDelete = $produk->varianGroups()->whereNotIn('id', $groupIdsDipakai)->get();
            foreach ($groupsToDelete as $g) {
                foreach ($g->varians as $v) {
                    if ($v->foto) {
                        Storage::disk('public')->delete($v->foto);
                    }
                }
                $g->delete();
            }
        });
    }
}
