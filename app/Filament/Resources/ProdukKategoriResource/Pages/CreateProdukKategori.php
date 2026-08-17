<?php

namespace App\Filament\Resources\ProdukKategoriResource\Pages;

use App\Filament\Resources\ProdukKategoriResource;
use App\Models\ProdukKategori;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProdukKategori extends CreateRecord
{
    protected static string $resource = ProdukKategoriResource::class;

    /**
     * Sub-tugas 3.15 (case-3-detail-produk.md): slug yang pernah dipakai
     * kategori yang sudah di-soft-delete tidak bisa dipakai ulang lewat
     * create() biasa (unique index DB tidak exclude trashed). Kalau slug
     * yang mau dibuat match row TRASHED, restore row itu & update
     * field-nya — user sengaja mau kategori itu ADA lagi, bukan bikin
     * baris data ganda yang membingungkan.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $trashed = ProdukKategori::onlyTrashed()
            ->where('slug', $data['slug'])
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update($data);

            return $trashed;
        }

        return static::getModel()::create($data);
    }
}
