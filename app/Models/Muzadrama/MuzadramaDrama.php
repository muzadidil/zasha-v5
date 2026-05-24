<?php

namespace App\Models\Muzadrama;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Drama series catalog sold via Muzadrama Telegram VIP bot.
 *
 * Each drama has many episodes (HasMany → MuzadramaEpisode). Soft-deleted
 * rows preserve audit trail; the catalog UI in the bot only lists active().
 *
 * @property int     $id
 * @property string  $nama
 * @property bool    $is_active
 * @property int     $urutan
 */
class MuzadramaDrama extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'muzadrama_dramas';

    protected $fillable = [
        'nama',
        'is_active',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan'    => 'integer',
        ];
    }

    /* =========================================================================
     | Relations
     | =======================================================================*/

    public function episodes(): HasMany
    {
        return $this->hasMany(MuzadramaEpisode::class, 'drama_id')
            ->orderBy('urutan');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
