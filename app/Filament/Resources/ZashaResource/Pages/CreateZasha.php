<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateZasha extends CreateRecord
{
    protected static string $resource = ZashaResource::class;

    /**
     * Field `kategoris` di form BUKAN kolom fisik `zashas` (relasi
     * many-to-many) — dulu diurus otomatis oleh Filament lewat
     * CheckboxList::relationship(). Sejak field itu diganti jadi
     * ->options() custom (supaya opsinya bisa dibatasi per golongan, lihat
     * ZashaResource::form()), Filament tidak lagi tahu cara handle field
     * ini otomatis: harus di-strip manual sebelum Zasha::create() (kolom
     * tidak dikenal DB) lalu di-sync manual ke pivot di afterCreate().
     */
    protected array $pendingKategoriIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingKategoriIds = $data['kategoris'] ?? [];
        unset($data['kategoris']);
        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->kategoris()->sync($this->pendingKategoriIds);
    }
}
