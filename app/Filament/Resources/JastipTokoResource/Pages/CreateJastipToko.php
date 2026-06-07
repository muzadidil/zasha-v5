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
     * Hanya mengisi field yang KOSONG — tidak menimpa yang sudah diisi admin.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $needsLat   = empty($data['lat']);
        $needsLng   = empty($data['lng']);
        $needsAlamat = empty($data['alamat']);

        if (($needsLat || $needsLng || $needsAlamat) && ! empty($data['zasha_id'])) {
            $zasha = Zasha::query()
                ->select(['id', 'lokasi_lat', 'lokasi_lng'])
                ->with('alamatDefault:id,zasha_id,alamat')
                ->find($data['zasha_id']);

            if ($zasha) {
                if ($needsLat)    $data['lat']    = $zasha->lokasi_lat;
                if ($needsLng)    $data['lng']    = $zasha->lokasi_lng;
                if ($needsAlamat) $data['alamat'] = $zasha->alamatDefault?->alamat;
            }
        }

        return $data;
    }
}
