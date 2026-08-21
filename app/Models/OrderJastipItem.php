<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model OrderJastipItem — line item produk jastip dalam satu order.
 *
 * harga + biaya_admin adalah SNAPSHOT saat order dibuat — tidak berubah
 * walau harga produk di-edit setelah order terbuat.
 *
 * Ajuan koreksi harga saat kurir belanja (case-19, port pola case-32 dari
 * `OrderJastipPickupItem`) — TAPI `harga` snapshot asli TIDAK di-overwrite,
 * koreksi disimpan di `harga_ajuan` terpisah untuk audit.
 *
 * @property int      $id
 * @property int      $order_id
 * @property ?int     $jastip_produk_id   null jika produk sudah dihapus
 * @property int      $qty
 * @property float    $harga              snapshot harga saat order (TIDAK PERNAH diubah)
 * @property ?float   $biaya_admin        snapshot biaya admin saat order
 * @property ?float   $harga_ajuan        koreksi harga kurir, null = belum pernah diajukan
 * @property ?string  $status             null|'pending'|'dikunci'|'ditolak' — null = tanpa ajuan (case-19)
 * @property \Illuminate\Support\Carbon|null $koreksi_expired_at
 */
class OrderJastipItem extends Model
{
    use HasFactory;

    protected $table = 'order_jastip_items';

    public const STATUS_PENDING = 'pending';
    public const STATUS_DIKUNCI = 'dikunci';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'order_id',
        'jastip_produk_id',
        'qty',
        'harga',
        'biaya_admin',
        'harga_ajuan',
        'status',
        'koreksi_expired_at',
    ];

    protected function casts(): array
    {
        return [
            'qty'                => 'integer',
            'harga'              => 'decimal:2',
            'biaya_admin'        => 'decimal:2',
            'harga_ajuan'        => 'decimal:2',
            'koreksi_expired_at' => 'datetime',
        ];
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(JastipProduk::class, 'jastip_produk_id');
    }

    public function varians(): HasMany
    {
        return $this->hasMany(OrderJastipItemVarian::class, 'order_jastip_item_id');
    }

    /* =========================================================================
     | Helper
     | =======================================================================*/

    /**
     * Subtotal item = (harga efektif + biaya_admin + sum tambah_harga varian) × qty.
     * Item `ditolak` (efektif) dikeluarkan dari perhitungan (return 0) di SATU
     * tempat ini — semua caller yang sum() subtotal() otomatis konsisten,
     * sama pola dengan OrderJastipPickupItem::subtotal() (case-32).
     */
    public function subtotal(): float
    {
        if ($this->statusEfektif() === self::STATUS_DITOLAK) {
            return 0;
        }

        $tambahHargaVarian = $this->varians->sum(fn ($v) => (float) $v->tambah_harga);
        $hargaEfektif       = (float) ($this->harga_ajuan ?? $this->harga);

        return ($hargaEfektif + (float) ($this->biaya_admin ?? 0) + $tambahHargaVarian) * $this->qty;
    }

    /**
     * Status efektif untuk OUTPUT — lazy-expiry auto-accept (sama pola
     * OrderJastipPickupItem::statusEfektif(), case-32). Tidak menulis ke DB,
     * cuma dianggap 'dikunci' begitu now() > koreksi_expired_at walau baris
     * DB masih 'pending'. Hostinger tidak punya queue worker.
     *
     * null (belum pernah diajukan) TETAP null — beda dari 'dikunci', dipakai
     * pemanggil untuk membedakan "tanpa ajuan" (tidak perlu approve/reject
     * UI sama sekali) vs "sudah dikunci" (ada histori ajuan yang disepakati).
     */
    public function statusEfektif(): ?string
    {
        if (
            $this->status === self::STATUS_PENDING
            && $this->koreksi_expired_at !== null
            && now()->greaterThan($this->koreksi_expired_at)
        ) {
            return self::STATUS_DIKUNCI;
        }

        return $this->status;
    }

    /**
     * Item punya ajuan yang sudah final (dikunci ATAU ditolak) — tidak bisa
     * diubah lagi lewat endpoint kunci/tolak. Item TANPA ajuan (status null)
     * dianggap TIDAK final di sini secara sengaja (belum ada apa-apa untuk
     * "difinalkan") — guard endpoint kunci/tolak tetap butuh cek status
     * bukan-null secara terpisah sebelum memanggil ini.
     */
    public function isFinal(): bool
    {
        return in_array($this->statusEfektif(), [self::STATUS_DIKUNCI, self::STATUS_DITOLAK], true);
    }
}
