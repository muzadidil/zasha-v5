<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model OrderJastipItemVarian — snapshot varian terpilih untuk satu item order jastip.
 *
 * nama_group + nama_varian + tambah_harga adalah SNAPSHOT saat order dibuat —
 * tidak berubah walau grup/varian produk diedit/dihapus setelahnya.
 *
 * @property int    $id
 * @property int    $order_jastip_item_id
 * @property string $nama_group     snapshot nama grup ("Topping")
 * @property string $nama_varian    snapshot nama varian ("Keju")
 * @property ?string $subopsi       snapshot sub-opsi terpilih ("2 sendok")
 * @property float  $tambah_harga   snapshot harga tambahan saat order
 */
class OrderJastipItemVarian extends Model
{
    use HasFactory;

    protected $table = 'order_jastip_item_varians';

    protected $fillable = [
        'order_jastip_item_id',
        'nama_group',
        'nama_varian',
        'subopsi',
        'tambah_harga',
    ];

    protected function casts(): array
    {
        return [
            'tambah_harga' => 'decimal:2',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderJastipItem::class, 'order_jastip_item_id');
    }
}
