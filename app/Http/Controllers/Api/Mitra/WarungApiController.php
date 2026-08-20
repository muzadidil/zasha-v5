<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipWarung;
use App\Services\DistanceService;
use App\Services\ProdukImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

/**
 * CRUD + search/gabung/undang Warung Master — API Flutter (auth:sanctum_zasha).
 * Mirror pola Api\Mitra\AlamatApiController.
 *
 * Konteks bisnis (refactor 16 Agustus 2026 — lihat
 * solution_and_problem/sub/2.1-warung-master-backend.md): warung fisik
 * adalah data SHARED antar mitra (many-to-many via jastip_toko_warung),
 * bukan lagi milik eksklusif 1 toko. Alur wajib: cari & pilih warung
 * existing dulu (search()), baru "gabung" (join()) atau "buat baru"
 * (store() — otomatis jadi owner). Produk boleh sama persis antar warung
 * berbeda, yang tidak boleh duplikat cuma DATA warungnya.
 *
 * Permission ala GitHub (dikonfirmasi user 16 Agustus 2026, lihat file
 * sub-tugas di atas bagian "2. Siapa boleh edit data master warung") —
 * 3 role di pivot (kolom `role`, migration 2026_08_16_160000):
 * - `owner`       — pembuat warung (store()). Edit + undang + transfer.
 * - `kontributor` — diundang owner (invite()). Boleh edit, TIDAK boleh
 *                   undang/transfer.
 * - `anggota`     — gabung sendiri (join()) TANPA diundang. Boleh jual
 *                   produk dari warung ini, TIDAK BOLEH edit data warung.
 *
 * Lihat docs/fitur/warung-per-produk.md untuk aturan bisnis produk.
 */
class WarungApiController extends Controller
{
    /** Batas warung per toko (anti-abuse storage, generous — bisa direvisi). */
    public const MAX_WARUNG = 1000;

    /** Role yang boleh edit data warung (nama/lokasi/jam) — bukan role jual produk. */
    private const ROLE_BOLEH_EDIT = ['owner', 'kontributor'];

    /**
     * Radius (meter) untuk anggap warung existing "sama" saat search —
     * default masuk akal (belum keputusan final user, lihat bagian
     * "Pertanyaan balik" di file sub-tugas 2.1). Dipakai bareng LIKE nama
     * supaya tidak match nama sama tapi beda kota.
     */
    private const SEARCH_RADIUS_METER = 100;

    /* =========================================================================
     | GET /api/v1/zasha/toko/warungs
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warungs = $toko->warungs()->orderBy('nama')->get();

        return response()->json([
            'warungs' => $warungs->map(fn (JastipWarung $w) => $this->present($w, $w->pivot->role))->all(),
            'max'     => self::MAX_WARUNG,
            'total'   => $warungs->count(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/warungs/search?nama=...&lat=...&lng=...
     |
     | Alur "cari & pilih dulu, baru isi produk" — dipanggil SEBELUM store()
     | supaya mitra tidak bikin baris warung baru untuk warung fisik yang
     | sudah ada. Filter nama (LIKE) DAN radius lokasi sekaligus supaya
     | tidak match nama sama tapi beda kota (mis. dua "Warung Bu Asri" di
     | kota berbeda).
     | =======================================================================*/
    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:150'],
            'lat'  => ['required', 'numeric', 'between:-90,90'],
            'lng'  => ['required', 'numeric', 'between:-180,180'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $nama = (string) $request->input('nama');
        $lat  = (float) $request->input('lat');
        $lng  = (float) $request->input('lng');

        $distance = app(DistanceService::class);

        $kandidat = JastipWarung::query()
            ->where('nama', 'like', '%' . $nama . '%')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get();

        $hasil = $kandidat
            ->filter(function (JastipWarung $w) use ($distance, $lat, $lng) {
                $meter = $distance->haversineKm($lat, $lng, (float) $w->lat, (float) $w->lng) * 1000;

                return $meter <= self::SEARCH_RADIUS_METER;
            })
            ->values();

        return response()->json([
            'warungs' => $hasil->map(fn (JastipWarung $w) => $this->present($w))->all(),
            'radius_meter' => self::SEARCH_RADIUS_METER,
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/warungs/{id}/gabung — "gabung" ke warung existing.
     |
     | TIDAK membuat row jastip_warung baru — cuma insert pivot
     | jastip_toko_warung (toko ini + warung yang dipilih), role 'anggota'
     | (boleh jual produk, TIDAK dapat hak edit data warung — beda dari
     | diundang via invite(), lihat docblock kelas).
     | =======================================================================*/
    public function join(Request $request, int $id): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warung = JastipWarung::find($id);
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return response()->json([
                'message' => 'Maksimal ' . self::MAX_WARUNG . ' warung. Hapus yang tidak terpakai dulu.',
            ], 422);
        }

        // Kalau toko ini sudah anggota (role apa pun, mis. sudah diundang jadi
        // kontributor sebelumnya) — jangan turunkan rolenya jadi 'anggota'.
        // syncWithoutDetaching TIDAK menimpa pivot existing, jadi ini aman.
        $toko->warungs()->syncWithoutDetaching([$warung->id => ['role' => 'anggota']]);
        $myRole = $toko->warungs()->where('jastip_warung.id', $warung->id)->first()->pivot->role;

        return response()->json([
            'message' => 'Berhasil gabung ke warung "' . $warung->nama . '".',
            'warung'  => $this->present($warung, $myRole),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs/{id}/undang — owner undang toko lain
     | jadi kontributor (boleh edit data warung).
     |
     | Target dicari by nomor HP mitra (field unique Zasha::hp) — paling
     | sederhana untuk implementasi awal, konsisten dengan cara mitra saling
     | kenal di lapangan (tukar nomor HP), tidak perlu kode undang terpisah.
     | =======================================================================*/
    public function invite(Request $request, int $id): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warung = $this->findAsOwnerOr403($toko, $id);
        if ($warung instanceof JsonResponse) {
            return $warung;
        }

        $validator = Validator::make($request->all(), [
            'hp' => ['required', 'string'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $targetZasha = \App\Models\Zasha::query()->where('hp', $request->input('hp'))->first();
        if ($targetZasha === null) {
            return response()->json(['message' => 'Mitra dengan nomor HP itu tidak ditemukan.'], 404);
        }

        $targetToko = $targetZasha->jastipToko;
        if ($targetToko === null) {
            return response()->json(['message' => 'Mitra itu belum punya toko jastip.'], 422);
        }

        if ($targetToko->id === $toko->id) {
            return response()->json(['message' => 'Tidak bisa mengundang toko sendiri.'], 422);
        }

        // Undang = beri/naikkan jadi role 'kontributor'. Kalau target sudah
        // owner (mustahil normal, cuma jaga-jaga race condition transfer),
        // jangan turunkan — owner tetap owner.
        $existingRole = $warung->tokos()->where('jastip_toko.id', $targetToko->id)->first()?->pivot->role;
        if ($existingRole === 'owner') {
            return response()->json(['message' => 'Mitra itu sudah menjadi owner warung ini.'], 422);
        }

        $warung->tokos()->syncWithoutDetaching([$targetToko->id => ['role' => 'kontributor']]);

        return response()->json([
            'message' => 'Berhasil mengundang "' . $targetToko->nama_toko . '" jadi kontributor warung "' . $warung->nama . '".',
            'warung'  => $this->present($warung->fresh()),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs/{id}/transfer-owner — owner pindahkan
     | status owner ke salah satu kontributor existing.
     |
     | Owner lama otomatis jadi 'kontributor' (bukan owner lagi) — TIDAK
     | dilepas dari warung, cuma turun peran, mirip transfer ownership repo
     | GitHub.
     | =======================================================================*/
    public function transferOwner(Request $request, int $id): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warung = $this->findAsOwnerOr403($toko, $id);
        if ($warung instanceof JsonResponse) {
            return $warung;
        }

        $validator = Validator::make($request->all(), [
            'toko_id' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $targetTokoId = (int) $request->input('toko_id');
        $targetPivot  = $warung->tokos()->where('jastip_toko.id', $targetTokoId)->first();

        if ($targetPivot === null || $targetPivot->pivot->role !== 'kontributor') {
            return response()->json([
                'message' => 'Target harus kontributor warung ini terlebih dahulu (undang dulu lewat endpoint undang).',
            ], 422);
        }

        // Owner lama -> kontributor, target -> owner. Dua update pivot,
        // dibungkus transaction supaya tidak pernah ada momen 0 atau 2 owner.
        \Illuminate\Support\Facades\DB::transaction(function () use ($warung, $toko, $targetTokoId) {
            $warung->tokos()->updateExistingPivot($toko->id, ['role' => 'kontributor']);
            $warung->tokos()->updateExistingPivot($targetTokoId, ['role' => 'owner']);
        });

        return response()->json([
            'message' => 'Kepemilikan warung "' . $warung->nama . '" berhasil dipindahkan.',
            'warung'  => $this->present($warung->fresh()),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs
     |
     | "Buat baru" — flow dipakai kalau search() tidak menemukan warung yang
     | cocok. Toko pembuat otomatis jadi anggota pertama (pivot) warung itu.
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return response()->json([
                'message' => 'Maksimal ' . self::MAX_WARUNG . ' warung. Hapus yang tidak terpakai dulu.',
            ], 422);
        }

        $data = $request->only(['nama', 'deskripsi', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup', 'is_aktif']);

        $warung = JastipWarung::create([
            'nama'           => $data['nama'],
            'deskripsi'      => $data['deskripsi'] ?? null,
            'alamat'         => $data['alamat'] ?? null,
            'lat'            => $data['lat'] ?? null,
            'lng'            => $data['lng'] ?? null,
            'jam_buka'       => $data['jam_buka'] ?? null,
            'jam_tutup'      => $data['jam_tutup'] ?? null,
            'is_aktif'       => $data['is_aktif'] ?? true,
        ]);

        // Pembuat warung otomatis jadi owner (bukan sekadar anggota) — lihat
        // docblock kelas soal model permission.
        $toko->warungs()->attach($warung->id, ['role' => 'owner']);

        return response()->json([
            'message' => 'Warung "' . $warung->nama . '" berhasil disimpan.',
            'warung'  => $this->present($warung, 'owner'),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/toko/warungs/{id}
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan, atau Anda tidak punya izin edit (role Anda di warung ini bukan owner/kontributor).'], 404);
        }

        $myRole = $warung->pivot->role;

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        $data = $request->only(['nama', 'deskripsi', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup', 'is_aktif']);

        $warung->update([
            'nama'      => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'alamat'    => $data['alamat'] ?? null,
            'lat'       => $data['lat'] ?? null,
            'lng'       => $data['lng'] ?? null,
            'jam_buka'  => $data['jam_buka'] ?? null,
            'jam_tutup' => $data['jam_tutup'] ?? null,
            'is_aktif'  => $data['is_aktif'] ?? $warung->is_aktif,
        ]);

        return response()->json([
            'message' => 'Warung berhasil diperbarui.',
            'warung'  => $this->present($warung->refresh(), $myRole),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs/{id}/foto — ganti foto warung sendiri
     | (case-6 fitur lanjutan, 17 Agustus 2026). Sebelumnya foto warung MURNI
     | fallback ke foto toko owner — sekarang warung boleh punya foto sendiri,
     | independen. Permission sama dengan update() (owner/kontributor via
     | ROLE_BOLEH_EDIT) — role 'anggota' TIDAK boleh.
     | =======================================================================*/
    public function uploadFoto(Request $request, int $id, ProdukImageService $imageService): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan, atau Anda tidak punya izin edit (role Anda di warung ini bukan owner/kontributor).'], 404);
        }

        $myRole = $warung->pivot->role;

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.required' => 'Pilih foto dulu.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'foto.max'      => 'Ukuran maksimal 10 MB.',
        ]);

        $path = $imageService->store($request->file('foto'), $warung->foto, 'jastip/warung');
        $warung->update(['foto' => $path]);

        // Web etalase (HomeViewServiceProvider::warungAktif()) cache 5 menit —
        // invalidasi biar foto baru langsung muncul, tidak nunggu TTL habis.
        Cache::forget('home.warung_aktif');

        return response()->json([
            'message' => 'Foto warung berhasil diperbarui.',
            'warung'  => $this->present($warung->refresh(), $myRole),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs/{id}/sampul — ganti foto sampul warung
     | (case-17, 21 Agustus 2026). COPY PERSIS pola uploadFoto() di atas,
     | target kolom `sampul` (header besar di detail warung) bukan `foto`
     | (profil kecil) — 2 gambar independen, tidak saling fallback.
     | =======================================================================*/
    public function uploadSampul(Request $request, int $id, ProdukImageService $imageService): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan, atau Anda tidak punya izin edit (role Anda di warung ini bukan owner/kontributor).'], 404);
        }

        $myRole = $warung->pivot->role;

        $request->validate([
            'sampul' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'sampul.required' => 'Pilih foto dulu.',
            'sampul.image'    => 'File harus berupa gambar.',
            'sampul.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'sampul.max'      => 'Ukuran maksimal 10 MB.',
        ]);

        $path = $imageService->store($request->file('sampul'), $warung->sampul, 'jastip/warung');
        $warung->update(['sampul' => $path]);

        Cache::forget('home.warung_aktif');

        return response()->json([
            'message' => 'Foto sampul warung berhasil diperbarui.',
            'warung'  => $this->present($warung->refresh(), $myRole),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/zasha/toko/warungs/{id}
     |
     | Warung sekarang shared antar toko — "hapus" dari sisi 1 toko berarti
     | LEPAS (detach pivot), bukan hapus datanya warung, KECUALI toko ini
     | anggota terakhir (baru soft-delete row jastip_warung-nya juga, biar
     | tidak ada warung yatim di database). Berlaku untuk SEMUA role (owner/
     | kontributor/anggota boleh keluar) — TIDAK butuh cek ROLE_BOLEH_EDIT,
     | beda dari update() yang memang mengubah data warung.
     |
     | Kalau yang keluar adalah OWNER dan masih ada anggota/kontributor lain
     | tersisa — owner harus transfer dulu sebelum keluar (dicegah di sini,
     | supaya warung tidak pernah "tanpa owner" selama masih ada penghuni).
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findMemberOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        $sisaLain = $warung->tokos()->where('jastip_toko.id', '!=', $toko->id)->count();

        if ($warung->pivot->role === 'owner' && $sisaLain > 0) {
            return response()->json([
                'message' => 'Anda owner warung ini dan masih ada mitra lain di dalamnya — pindahkan kepemilikan dulu sebelum keluar.',
            ], 422);
        }

        $toko->warungs()->detach($warung->id);

        if ($warung->tokos()->count() === 0) {
            // Produk yang masih assign ke warung ini otomatis warung_id ->
            // null (FK nullOnDelete di migration) — fallback ke lokasi/jam
            // toko langsung, TIDAK ikut terhapus.
            $warung->delete();
        }

        return response()->json(['message' => 'Warung berhasil dihapus.']);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function validateBody(Request $request): ?JsonResponse
    {
        // lat/lng WAJIB (2 Agustus 2026) — dulu nullable dengan fallback ke
        // lokasi akun mitra (JastipToko::latEfektif()), yang menyebabkan
        // ongkir dihitung dari lokasi yang salah kalau warung belum diisi
        // koordinatnya. Warung = lokasi fisik tempat mitra jemput barang,
        // TIDAK boleh dianggap "lengkap" tanpa koordinat sendiri.
        $validator = Validator::make($request->all(), [
            'nama'       => ['required', 'string', 'max:150'],
            'deskripsi'  => ['nullable', 'string', 'max:1000'],
            'alamat'     => ['nullable', 'string', 'max:500'],
            'lat'        => ['required', 'numeric', 'between:-90,90'],
            'lng'        => ['required', 'numeric', 'between:-180,180'],
            'jam_buka'   => ['nullable', 'date_format:H:i'],
            'jam_tutup'  => ['nullable', 'date_format:H:i'],
            'is_aktif'   => ['nullable', 'boolean'],
        ], [
            'lat.required' => 'Lokasi warung wajib diisi — pilih di peta dulu.',
            'lng.required' => 'Lokasi warung wajib diisi — pilih di peta dulu.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    /**
     * Dipakai update() — HANYA anggota dengan role boleh-edit (owner atau
     * kontributor, lihat ROLE_BOLEH_EDIT) yang lolos. Role 'anggota' (gabung
     * tanpa diundang) TIDAK boleh edit data warung, walau tetap anggota sah
     * warung (boleh jual produk).
     */
    private function findOwnedOr404($toko, int $id): ?JastipWarung
    {
        return $toko->warungs()
            ->where('jastip_warung.id', $id)
            ->wherePivotIn('role', self::ROLE_BOLEH_EDIT)
            ->first();
    }

    /** Dipakai destroy() — anggota APA PUN (semua role) boleh keluar dari warung. */
    private function findMemberOr404($toko, int $id): ?JastipWarung
    {
        return $toko->warungs()->where('jastip_warung.id', $id)->first();
    }

    /**
     * Dipakai invite()/transferOwner() — HANYA owner yang lolos. Return
     * JsonResponse 403/404 langsung kalau gagal (caller cukup cek
     * `instanceof JsonResponse`), supaya pesan error beda antara "warung
     * tidak ada"/"bukan anggota" vs "anggota tapi bukan owner".
     */
    private function findAsOwnerOr403($toko, int $id): JastipWarung|JsonResponse
    {
        $warung = $toko->warungs()->where('jastip_warung.id', $id)->first();
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        if ($warung->pivot->role !== 'owner') {
            return response()->json(['message' => 'Hanya owner warung yang boleh melakukan ini.'], 403);
        }

        return $warung;
    }

    /**
     * `$myRole` opsional — role pivot toko yang sedang request (owner/
     * kontributor/anggota), dikirim ke Flutter supaya UI tahu boleh tampilkan
     * tombol edit/undang/transfer atau tidak. Null kalau konteksnya bukan
     * "warung milik toko ini" (mis. hasil search() lintas semua warung).
     */
    private function present(JastipWarung $warung, ?string $myRole = null): array
    {
        return [
            'id'            => $warung->id,
            'nama'          => $warung->nama,
            'deskripsi'     => $warung->deskripsi,
            'foto_url'      => $warung->foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($warung->foto) : null,
            'sampul_url'    => $warung->sampul ? \Illuminate\Support\Facades\Storage::disk('public')->url($warung->sampul) : null,
            'alamat'        => $warung->alamat,
            'lat'           => $warung->lat !== null ? (float) $warung->lat : null,
            'lng'           => $warung->lng !== null ? (float) $warung->lng : null,
            'jam_buka'      => $warung->jam_buka !== null ? substr($warung->jam_buka, 0, 5) : null,
            'jam_tutup'     => $warung->jam_tutup !== null ? substr($warung->jam_tutup, 0, 5) : null,
            'sedang_buka'   => $warung->sedangBuka(),
            'is_aktif'      => (bool) $warung->is_aktif,
            'my_role'       => $myRole,
            'boleh_edit'    => $myRole !== null && in_array($myRole, self::ROLE_BOLEH_EDIT, true),
            'created_at'    => $warung->created_at?->toIso8601String(),
            'updated_at'    => $warung->updated_at?->toIso8601String(),
        ];
    }
}
