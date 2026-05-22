<?php

namespace App\Filament\Resources\ModerationKeywordResource\Pages;

use App\Filament\Resources\ModerationKeywordResource;
use App\Models\ModerationKeyword;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListModerationKeywords extends ListRecords
{
    protected static string $resource = ModerationKeywordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Keyword'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'blacklist' => Tab::make('Blacklist')
                ->icon('heroicon-o-no-symbol')
                ->badgeColor('danger')
                ->badge(fn () => ModerationKeyword::active()->blacklist()->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('jenis', ModerationKeyword::JENIS_BLACKLIST)),

            'sensitif' => Tab::make('Sensitif')
                ->icon('heroicon-o-exclamation-triangle')
                ->badgeColor('warning')
                ->badge(fn () => ModerationKeyword::active()->sensitif()->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('jenis', ModerationKeyword::JENIS_SENSITIF)),
        ];
    }
}
