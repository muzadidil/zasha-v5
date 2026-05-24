<?php

namespace App\Models\Muzadrama;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Single episode within a drama series.
 *
 * `file_id` is a Telegram media pointer — the bot re-sends the video by
 * referencing this string, so binary content NEVER touches our storage.
 *
 * `is_free` marks teaser/trial episodes that bypass the VIP gate.
 *
 * @property int     $id
 * @property int     $drama_id
 * @property string  $file_id
 * @property ?string $caption
 * @property int     $urutan
 * @property bool    $is_free
 */
class MuzadramaEpisode extends Model
{
    use HasFactory;

    protected $table = 'muzadrama_episodes';

    protected $fillable = [
        'drama_id',
        'file_id',
        'caption',
        'urutan',
        'is_free',
    ];

    protected function casts(): array
    {
        return [
            'urutan'  => 'integer',
            'is_free' => 'boolean',
        ];
    }

    /* =========================================================================
     | Relations
     | =======================================================================*/

    public function drama(): BelongsTo
    {
        return $this->belongsTo(MuzadramaDrama::class, 'drama_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeFree(Builder $q): Builder
    {
        return $q->where('is_free', true);
    }
}
