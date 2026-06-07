<?php

namespace App\Filament\Resources\JastipTokoResource\Pages;

use App\Filament\Resources\JastipTokoResource;
use App\Models\Zasha;
use Filament\Resources\Pages\CreateRecord;

class CreateJastipToko extends CreateRecord
{
    protected static string $resource = JastipTokoResource::class;

    /**
     * Sebelum record toko dibuat, salin lokasi & alamat dari mitra
     * jika admin tidak mengisi koordinat secara manual.
     * Sumber: zasha_alamats via relasi alamatDefault (bukan kolom zashas.lokasi_lat/lng).
     * Hanya mengisi field yang KOSONG — tidak menimpa yang sudah diisi admin.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $needsLat    = empty($data['lat']);
        $needsLng    = empty($data['lng']);
        $needsAlamat = empty($data['alamat']);

        if (($needsLat || $needsLng || $needsAlamat) && ! empty($data['zasha_id'])) {
            $zasha = Zasha::query()
                ->select('id')
                ->with('alamatDefault:id,zasha_id,lokasi_lat,lokasi_lng,alamat')
                ->find($data['zasha_id']);

            $alamatDefault = $zasha?->alamatDefault;

            if ($alamatDefault) {
                if ($needsLat)    $data['lat']    = $alamatDefault->lokasi_lat;
                if ($needsLng)    $data['lng']    = $alamatDefault->lokasi_lng;
                if ($needsAlamat) $data['alamat'] = $alamatDefault->alamat;
            }
            // Kalau alamatDefault null → biarkan kosong, admin bisa isi manual
        }

        return $data;
    }
}
