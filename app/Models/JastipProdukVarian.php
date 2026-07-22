<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model JastipProdukVarian — satu pilihan varian dalam sebuah grup.
 *
 * Contoh: "Standard" (harga=10000), "Extra" (harga=12000).
 *
 * `harga` = ABSOLUT, sumber kebenaran untuk UI mitra (Tahap B, diisi via
 * ProdukApiController). `tambah_harga` = DELTA dari harga dasar produk,
 * dihitung otomatis oleh ProdukApiController setiap kali varian
 * disimpan/diupdate — dipakai `JastipOrderApiController` (checkout
 * pelanggan) untuk hitung total harga order. JANGAN hitung ulang
 * `tambah_harga` di tempat lain — sumbernya cuma satu (lihat
 * ProdukApiController::upsertVarianGroups()).
 *
 * @property int     $id
 * @property int     $group_id
 * @property string  $nama
 * @property ?float  $harga
 * @property float   $tambah_harga
 * @property ?string $foto
 * @property ?array  $subopsi  daftar pilihan dropdown setelah varian dicentang
 * @property int     $urutan
 */
class JastipProdukVarian extends Model
{
    use HasFactory;

    protected $table = 'jastip_produk_varians';

    protected $fillable = [
        'group_id',
        'nama',
        'harga',
        'tambah_harga',
        'foto',
        'subopsi',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'harga'        => 'decimal:2',
            'tambah_harga' => 'decimal:2',
            'subopsi'      => 'array',
            'urutan'       => 'integer',
        ];
    }

    /* =========================================================================
     | Sub-opsi helpers
     |
     | Format simpan (baru): [{"nama":"2 sendok","harga":2000}, ...]
     | Format simpan (lama): ["1 sendok","2 sendok"] → dianggap harga 0.
     | Format input mitra  : string "nama" atau "nama=harga" (web & app
     | kirim array of string dari 1 kolom teks dipisah koma), atau object
     | {nama, harga} langsung.
     | =======================================================================*/

    /**
     * Sanitasi payload sub-opsi dari form/API → array [{nama, harga}] atau
     * null kalau kosong. Cap 100 char per nama, 20 opsi, dedup by nama.
     */
    public static function sanitizeSubopsi(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $out = collect($raw)
            ->map(function ($el) {
                if (is_array($el)) {
                    $nama  = trim((string) ($el['nama'] ?? ''));
                    $harga = max(0, (int) ($el['harga'] ?? 0));
                } elseif (is_string($el)) {
                    // "nama=harga" → harga opsional (mis. "Extra cabe=5000")
                    if (preg_match('/^(.*?)=\s*([\d.,]+)\s*$/', $el, $m)) {
                        $nama  = trim($m[1]);
                        $harga = max(0, (int) str_replace(['.', ','], '', $m[2]));
                    } else {
                        $nama  = trim($el);
                        $harga = 0;
                    }
                } else {
                    return null;
                }

                return $nama === '' ? null : ['nama' => mb_substr($nama, 0, 100), 'harga' => $harga];
            })
            ->filter()
            ->unique(fn ($o) => $o['nama'])
            ->take(20)
            ->values()
            ->all();

        return $out === [] ? null : $out;
    }

    /** Sub-opsi ternormalisasi untuk dibaca: selalu [{nama, harga}]. */
    public function subopsiNormalized(): array
    {
        return collect($this->subopsi ?? [])
            ->map(fn ($el) => is_array($el)
                ? ['nama' => (string) ($el['nama'] ?? ''), 'harga' => max(0, (int) ($el['harga'] ?? 0))]
                : ['nama' => (string) $el, 'harga' => 0])
            ->filter(fn ($o) => $o['nama'] !== '')
            ->values()
            ->all();
    }

    /** Harga sub-opsi berdasarkan nama pilihan pelanggan (0 kalau tak ketemu). */
    public function subopsiHargaFor(?string $nama): int
    {
        if ($nama === null) {
            return 0;
        }

        foreach ($this->subopsiNormalized() as $o) {
            if ($o['nama'] === $nama) {
                return (int) $o['harga'];
            }
        }

        return 0;
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function group(): BelongsTo
    {
        return $this->belongsTo(JastipProdukVarianGroup::class, 'group_id');
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('nama');
    }
}
