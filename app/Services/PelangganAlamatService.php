<?php

namespace App\Services;

use App\Exceptions\AlamatException;
use App\Models\Pelanggan;
use App\Models\PelangganAlamat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PelangganAlamatService — semua operasi alamat tersimpan pelanggan.
 *
 * Caller (Controller web Blade / API Flutter) HARUS pakai service ini —
 * tidak boleh sentuh `PelangganAlamat::create/update/delete` langsung
 * supaya aturan bisnis konsisten lintas medium:
 *  - max 5 alamat per pelanggan
 *  - auto-default kalau alamat pertama
 *  - atomic unset default lama → set default baru
 *  - auto-promote alamat tertua jadi default kalau yang dihapus default
 *
 * is_default invariant (max 1 alamat dengan is_default=true per pelanggan)
 * di-enforce di sini, BUKAN DB unique constraint — alasannya: atomic
 * "unset lama → set baru" lebih simpel tanpa langkah 2-step bypass.
 */
class PelangganAlamatService
{
    /** Batas alamat per pelanggan (anti-abuse storage). */
    public const MAX_ALAMAT_PER_PELANGGAN = 5;

    /* =========================================================================
     | LIST
     | =======================================================================*/

    /**
     * Daftar alamat tersimpan pelanggan. Sorted: default-first → created_at ASC.
     *
     * @return Collection<int, PelangganAlamat>
     */
    public function list(Pelanggan $pelanggan): Collection
    {
        return $pelanggan->alamats()->get();
    }

    /* =========================================================================
     | OWNED LOOKUP
     | =======================================================================*/

    /**
     * Ambil alamat by id, pastikan milik pelanggan. ModelNotFoundException
     * (→ 404 di web/API) kalau bukan miliknya.
     */
    public function loadOwned(Pelanggan $pelanggan, int $id): PelangganAlamat
    {
        return PelangganAlamat::query()
            ->where('id', $id)
            ->where('pelanggan_id', $pelanggan->id)
            ->firstOrFail();
    }

    /* =========================================================================
     | CREATE
     | =======================================================================*/

    /**
     * Buat alamat baru.
     *
     * Aturan:
     *  - Max MAX_ALAMAT_PER_PELANGGAN (throws AlamatException)
     *  - Kalau alamat pertama → auto-set is_default=true (override input)
     *  - Kalau is_default=true → unset default lama (atomic dalam transaction)
     *
     * @param  array{label:string, alamat:string, lokasi_lat?:?float, lokasi_lng?:?float, is_default?:?bool}  $data
     *
     * @throws AlamatException
     */
    public function create(Pelanggan $pelanggan, array $data): PelangganAlamat
    {
        return DB::transaction(function () use ($pelanggan, $data) {
            $count = $pelanggan->alamats()->count();

            if ($count >= self::MAX_ALAMAT_PER_PELANGGAN) {
                throw AlamatException::maxTerlampaui(self::MAX_ALAMAT_PER_PELANGGAN);
            }

            $isDefault = (bool) ($data['is_default'] ?? false);

            // Alamat pertama → otomatis default
            if ($count === 0) {
                $isDefault = true;
            }

            if ($isDefault) {
                $pelanggan->alamats()->where('is_default', true)->update(['is_default' => false]);
            }

            return PelangganAlamat::create([
                'pelanggan_id' => $pelanggan->id,
                'label'        => $data['label'],
                'alamat'       => $data['alamat'],
                'lokasi_lat'   => $data['lokasi_lat'] ?? null,
                'lokasi_lng'   => $data['lokasi_lng'] ?? null,
                'is_default'   => $isDefault,
            ]);
        });
    }

    /* =========================================================================
     | UPDATE
     | =======================================================================*/

    /**
     * Update alamat. Caller (controller) sudah resolve owned-by via loadOwned.
     *
     * @param  array{label:string, alamat:string, lokasi_lat?:?float, lokasi_lng?:?float, is_default?:?bool}  $data
     */
    public function update(PelangganAlamat $alamat, array $data): PelangganAlamat
    {
        return DB::transaction(function () use ($alamat, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false);

            // Kalau request flip ke default (sebelumnya bukan default) → unset
            // default lama supaya invariant max 1 per pelanggan terjaga.
            if ($isDefault && ! $alamat->is_default) {
                PelangganAlamat::query()
                    ->where('pelanggan_id', $alamat->pelanggan_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $alamat->update([
                'label'      => $data['label'],
                'alamat'     => $data['alamat'],
                'lokasi_lat' => $data['lokasi_lat'] ?? null,
                'lokasi_lng' => $data['lokasi_lng'] ?? null,
                'is_default' => $isDefault,
            ]);

            return $alamat->refresh();
        });
    }

    /* =========================================================================
     | DESTROY
     | =======================================================================*/

    /**
     * Hapus alamat. Kalau yang dihapus adalah default, auto-promote alamat
     * tertua sebagai default baru (supaya pelanggan tetap punya default).
     */
    public function destroy(PelangganAlamat $alamat): void
    {
        DB::transaction(function () use ($alamat) {
            $pelangganId = $alamat->pelanggan_id;
            $wasDefault  = $alamat->is_default;

            $alamat->delete();

            if ($wasDefault) {
                $promote = PelangganAlamat::query()
                    ->where('pelanggan_id', $pelangganId)
                    ->orderBy('created_at')
                    ->first();
                $promote?->update(['is_default' => true]);
            }
        });
    }

    /* =========================================================================
     | SET DEFAULT
     | =======================================================================*/

    /**
     * Set alamat sebagai default. Atomic: unset semua default pelanggan ini
     * (termasuk alamat lain) → set alamat ini = true.
     */
    public function setDefault(PelangganAlamat $alamat): PelangganAlamat
    {
        return DB::transaction(function () use ($alamat) {
            PelangganAlamat::query()
                ->where('pelanggan_id', $alamat->pelanggan_id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $alamat->update(['is_default' => true]);

            return $alamat->refresh();
        });
    }
}
