<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model ProdukMasterBarcode — 1 master boleh punya BANYAK barcode
 * (mis. pabrik ganti kemasan, barang sama). Lihat
 * docs/solution_and_problem/case-3-detail-produk.md § A2.
 *
 * `barcode` UNIQUE global — dua master TIDAK BOLEH pakai barcode sama
 * (ditegakkan hard-block di Filament, lihat ProdukMasterResource).
 *
 * @property int    $id
 * @property int    $produk_master_id
 * @property string $barcode
 */
class ProdukMasterBarcode extends Model
{
    protected $table = 'produk_master_barcodes';

    protected $fillable = [
        'produk_master_id',
        'barcode',
    ];

    public function produkMaster(): BelongsTo
    {
        return $this->belongsTo(ProdukMaster::class, 'produk_master_id');
    }
}
