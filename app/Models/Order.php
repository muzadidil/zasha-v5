<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Model Order — entitas paling kritis di marketplace Zasha v5.
 *
 * Komisi 5% dihitung otomatis di Model::booted (creating hook).
 * Saat zasha "Ambil", komisi dipotong dari saldo zasha via OrderService::takeOrder.
 *
 * Aturan utama (lihat MASTER SPEC):
 *  - Tidak ada cancel setelah matching (§ 7.5)
 *  - Tag eksklusif 5 menit untuk booking ulang (§ 7.3)
 *  - Komisi hangus jika cancel/dispute (§ 4.2)
 *
 * @property int      $id
 * @property string   $uuid
 * @property int      $pelanggan_id
 * @property string   $kategori
 * @property ?string  $title
 * @property string   $deskripsi
 * @property ?array   $rincian
 * @property float    $budget
 * @property float    $komisi
 * @property ?float   $lokasi_lat
 * @property ?float   $lokasi_lng
 * @property string   $alamat
 * @property string   $metode_bayar
 * @property ?array   $metode_bayar_detail
 * @property string   $timeout_type        singkat|panjang
 * @property \Illuminate\Support\Carbon $timeout_at
 * @property string   $status              pending|diambil|selesai|expired|cancelled (legacy FCFS) | mencari|nego|sepakat|berjalan|batal (bidding Tahap A)
 * @property ?int     $zasha_id
 * @property ?\Illuminate\Support\Carbon $matched_at
 * @property string   $tier_required       1|2
 * @property bool     $is_fisik
 * @property bool     $is_malam
 * @property bool     $is_luar_kota
 * @property bool     $is_kategori_sensitif
 * @property ?\Illuminate\Support\Carbon $flagged_at
 * @property ?string  $flagged_reason
 * @property string   $moderation_status   clean|review|blocked
 *
 * Kolom bidding (Tahap A):
 * @property ?int     $harga_ajuan         Harga awal pelanggan (≥ kategori.harga_minimum)
 * @property ?int     $harga_sepakat       Harga final setelah accept offer
 * @property ?string  $pin                 6 digit konfirmasi ketemu
 * @property ?\Illuminate\Support\Carbon $pin_confirmed_at
 * @property ?\Illuminate\Support\Carbon $batal_at
 * @property ?string  $batal_reason
 */
class Order extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    /* =========================================================================
     | Konstanta bisnis
     | =======================================================================*/

    /** Persentase komisi Zasha.online (skin in the game, dipotong di depan). */
    public const KOMISI_PERCENT = 5;

    /* --- Status FCFS legacy --- */
    public const STATUS_PENDING   = 'pending';
    public const STATUS_DIAMBIL   = 'diambil';
    public const STATUS_SELESAI   = 'selesai';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    /* --- Status Bidding (Tahap A) --- */
    public const STATUS_MENCARI   = 'mencari';
    public const STATUS_NEGO      = 'nego';
    public const STATUS_SEPAKAT   = 'sepakat';
    public const STATUS_BERJALAN  = 'berjalan';
    public const STATUS_BATAL     = 'batal';

    /** Status bidding yang masih aktif (boleh terima offer baru). */
    public const STATUSES_BIDDABLE = [
        self::STATUS_MENCARI,
        self::STATUS_NEGO,
    ];

    /** Status yang LOCK mitra (gak bisa submit offer ke order lain). */
    public const STATUSES_LOCK_MITRA = [
        self::STATUS_SEPAKAT,
        self::STATUS_BERJALAN,
    ];

    /**
     * Status order yang membuat pelanggan tidak bisa post order baru
     * (order belum benar-benar tutup di sisi pelanggan).
     *
     * Simetris dengan STATUSES_LOCK_MITRA untuk sisi mitra. Dipakai
     * BiddingService::createOrder sebagai blocker. Status `selesai`
     * TIDAK termasuk di sini — selesai diblokir terpisah lewat cek
     * "belum kasih rating ke mitra" (lihat BiddingService).
     */
    public const STATUSES_ACTIVE_PELANGGAN = [
        self::STATUS_MENCARI,
        self::STATUS_NEGO,
        self::STATUS_SEPAKAT,
        self::STATUS_BERJALAN,
    ];

    /** Batas timeout type "singkat" — 1 jam dalam detik. */
    public const TIMEOUT_SINGKAT_MAX = 3600;

    /** Batas timeout type "panjang" — 30 hari dalam detik. */
    public const TIMEOUT_PANJANG_MAX = 2_592_000;

    protected $fillable = [
        'uuid',
        'pelanggan_id',
        'kategori_id',
        'jastip_toko_id',
        // Voucher gratis ongkir (kampanye akuisisi pelanggan) — order yang
        // memakainya SELALU terkunci ke pemilik toko, lihat
        // JastipKurirService::alasanTidakBolehDilempar().
        'voucher_id',
        'kategori',
        'title',
        'deskripsi',
        'rincian',
        'budget',
        'komisi',
        'lokasi_lat',
        'lokasi_lng',
        'alamat',
        // Hasil reverse-geocode "Desa, Kecamatan, Kabupaten" dari lokasi_lat/
        // lokasi_lng — di-cache sekali saat createOrder (BiddingService),
        // dipakai BiddingPresenter audience mitra_board sebagai fallback
        // areaSnippet(alamat) yang lama.
        'alamat_area',
        'metode_bayar',
        'metode_bayar_detail',
        'timeout_type',
        'timeout_at',
        // Jadwal pelaksanaan (kategori butuh_jadwal, mis. travel/charter)
        'jadwal_mulai',
        'status',
        'zasha_id',
        'matched_at',
        'expired_at',
        'tier_required',
        'is_fisik',
        'is_malam',
        'is_luar_kota',
        'is_kategori_sensitif',
        'flagged_at',
        'flagged_reason',
        'moderation_status',
        // Bidding (Tahap A)
        'harga_ajuan',
        'harga_sepakat',
        // Ongkir gratis/potongan per produk (jastip) — docs/fitur/ongkir-per-produk.md
        'ongkir_locked',
        'ongkir_lock_label',
        'pin',
        'pin_confirmed_at',
        // PIN handover (Jastip multi-lokasi, gerbang serah terima KEDUA) —
        // TAMPILAN SAJA, tidak divalidasi backend. Lihat
        // BiddingService::generateHandoverPin()/selesaikanHandover() dan
        // prompts/koreksi-2-handover-pin-masih-salah.md.
        'pin_handover',
        'batal_at',
        'batal_reason',
        // Live tracking mitra (Step 4a) — di-expose ke pelanggan via presenter
        // hanya saat audience='pelanggan' + status=sepakat.
        'lokasi_mitra_lat',
        'lokasi_mitra_lng',
        'lokasi_mitra_updated_at',
        // Jastip / kurir — alamat & koordinat titik pickup (toko/warung)
        'alamat_pickup',
        'alamat_pickup_lat',
        'alamat_pickup_lng',
        // Jastip kurir-talangan — order toko diantar mitra lain saat pemilik
        // toko sedang mengantar order lain. Lihat config/jastip.php.
        'kurir_dibuka_at',
        'barang_diserahkan_at',
        'talangan_kurir',
    ];

    protected function casts(): array
    {
        return [
            'lokasi_lat'          => 'float',
            'lokasi_lng'          => 'float',
            'budget'              => 'decimal:2',
            'komisi'              => 'decimal:2',
            'metode_bayar_detail' => 'array',
            'rincian'             => 'array',
            'timeout_at'          => 'datetime',
            'jadwal_mulai'        => 'datetime',
            'matched_at'          => 'datetime',
            'expired_at'          => 'datetime',
            'flagged_at'          => 'datetime',
            'is_fisik'            => 'boolean',
            'is_malam'            => 'boolean',
            'is_luar_kota'        => 'boolean',
            'is_kategori_sensitif'=> 'boolean',
            'harga_ajuan'         => 'integer',
            'harga_sepakat'       => 'integer',
            'ongkir_locked'       => 'boolean',
            'pin_confirmed_at'    => 'datetime',
            'batal_at'            => 'datetime',
            'lokasi_mitra_lat'    => 'float',
            'lokasi_mitra_lng'    => 'float',
            'lokasi_mitra_updated_at' => 'datetime',
            'alamat_pickup_lat'   => 'float',
            'alamat_pickup_lng'   => 'float',
            'kurir_dibuka_at'     => 'datetime',
            'barang_diserahkan_at'=> 'datetime',
            'talangan_kurir'      => 'decimal:2',
        ];
    }

    /* =========================================================================
     | Jastip kurir-talangan
     | =======================================================================*/

    /**
     * Order produk toko yang pengantarnya BUKAN pemilik toko.
     *
     * Diturunkan, bukan kolom flag — `zasha_id` sudah menjadi satu-satunya
     * sumber kebenaran "siapa yang mengantar". Butuh relasi `jastipToko`
     * ter-load (atau akan lazy-load) untuk membandingkan pemiliknya.
     */
    public function diantarKurirLain(): bool
    {
        if ($this->jastip_toko_id === null || $this->zasha_id === null) {
            return false;
        }

        return $this->jastipToko?->zasha_id !== $this->zasha_id;
    }

    /** Order toko sudah dilempar ke kurir tapi belum ada yang mengambil. */
    public function menungguKurir(): bool
    {
        return $this->kurir_dibuka_at !== null
            && $this->zasha_id === null
            && $this->status === self::STATUS_NEGO;
    }

    /* =========================================================================
     | Boot hooks
     | =======================================================================*/

    /**
     * - Auto-generate UUID saat creating
     * - Auto-calculate komisi = budget × 5% (LEGACY FCFS, dipotong saat takeOrder)
     *
     * Untuk order bidding (Tahap A): kolom komisi di-set saat
     * BiddingService::confirmPin (harga_sepakat × 5%). booted hook ini tetap
     * jalan tapi hasil = 0 kalau budget null (order bidding awal). Bidding
     * akan overwrite komisi saat PIN.
     */
    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }

            // Komisi dihitung dari budget × 5%. Dibulatkan ke 2 desimal.
            // Kalau budget null (order bidding), komisi = 0 (di-overwrite di confirmPin).
            $order->komisi = round(
                ((float) ($order->budget ?? 0)) * self::KOMISI_PERCENT / 100,
                2
            );
        });
    }

    /* =========================================================================
     | Relasi
     | =======================================================================*/

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    /**
     * Master kategori (nullable — order lama / free-form bisa null).
     * Dinamai `kategoriRef` agar tidak konflik dengan kolom string `kategori`
     * yang menyimpan snapshot nama saat order dibuat.
     */
    public function kategoriRef(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /** Zasha yang mengambil order. */
    public function zasha(): BelongsTo
    {
        return $this->belongsTo(Zasha::class, 'zasha_id');
    }

    /** Semua rating yang terkait dengan order ini (max 2: dari pelanggan & zasha). */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /** Tawaran mitra untuk order bidding (Tahap A). */
    public function offers(): HasMany
    {
        return $this->hasMany(OrderOffer::class);
    }

    /** Toko jastip asal order (null = order jasa biasa, bukan jastip). */
    public function jastipToko(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JastipToko::class, 'jastip_toko_id');
    }

    /** Voucher gratis ongkir yang dipakai order ini (nullable). */
    public function voucher(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /** Line items produk jastip dalam order ini. */
    public function jastipItems(): HasMany
    {
        return $this->hasMany(OrderJastipItem::class);
    }

    /** Titik-titik pickup Jastip Custom (belanja bebas, tanpa katalog). */
    public function jastipPickups(): HasMany
    {
        return $this->hasMany(OrderJastipPickup::class)->orderBy('urutan');
    }

    /** Detail 3-titik Ojek (kategori tipe_lokasi='ojek') — lihat OrderOjekDetail. */
    public function ojekDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrderOjekDetail::class);
    }

    /** Detail 3-titik Jastip generik (kategori tipe_lokasi='jastip') — lihat OrderJastipDetail. */
    public function jastipDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrderJastipDetail::class);
    }

    /** Detail 3-titik Kurir (kategori tipe_lokasi='kurir') — lihat OrderKurirDetail. */
    public function kurirDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrderKurirDetail::class);
    }

    /* =========================================================================
     | Helper status
     | =======================================================================*/

    /* --- Status FCFS legacy --- */
    public function isPending(): bool   { return $this->status === self::STATUS_PENDING; }
    public function isDiambil(): bool   { return $this->status === self::STATUS_DIAMBIL; }
    public function isSelesai(): bool   { return $this->status === self::STATUS_SELESAI; }
    public function isExpired(): bool   { return $this->status === self::STATUS_EXPIRED; }
    public function isCancelled(): bool { return $this->status === self::STATUS_CANCELLED; }

    /* --- Status Bidding (Tahap A) --- */
    public function isMencari(): bool   { return $this->status === self::STATUS_MENCARI; }
    public function isNego(): bool      { return $this->status === self::STATUS_NEGO; }
    public function isSepakat(): bool   { return $this->status === self::STATUS_SEPAKAT; }
    public function isBerjalan(): bool  { return $this->status === self::STATUS_BERJALAN; }
    public function isBatal(): bool     { return $this->status === self::STATUS_BATAL; }

    /** Order masih bisa terima offer baru dari mitra. */
    public function isBiddable(): bool
    {
        return in_array($this->status, self::STATUSES_BIDDABLE, true)
            && $this->moderation_status === 'clean'
            && ! $this->isExpiredByTime();
    }

    /** Cek apakah waktu timeout sudah lewat (terlepas dari status DB). */
    public function isExpiredByTime(): bool
    {
        return $this->timeout_at !== null && $this->timeout_at->isPast();
    }

    /** Order layak diambil oleh zasha mana pun. */
    public function canBeTaken(): bool
    {
        return $this->isPending()
            && $this->moderation_status === 'clean'
            && ! $this->isExpiredByTime();
    }

    /** Warna badge status untuk Filament table. */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            // FCFS legacy
            self::STATUS_PENDING, self::STATUS_MENCARI => 'warning',
            self::STATUS_DIAMBIL, self::STATUS_SEPAKAT, self::STATUS_NEGO => 'info',
            self::STATUS_BERJALAN  => 'primary',
            self::STATUS_SELESAI   => 'success',
            self::STATUS_EXPIRED   => 'gray',
            self::STATUS_CANCELLED,
            self::STATUS_BATAL     => 'danger',
            default                => 'gray',
        };
    }

    /* =========================================================================
     | Scopes
     | =======================================================================*/

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    /** Pending + moderation clean + belum lewat timeout (legacy FCFS board). */
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING)
            ->where('moderation_status', 'clean')
            ->where('timeout_at', '>', now());
    }

    /** Order bidding masih terbuka (mencari/nego + clean + belum timeout). */
    public function scopeBiddable(Builder $q): Builder
    {
        return $q->whereIn('status', self::STATUSES_BIDDABLE)
            ->where('moderation_status', 'clean')
            ->where('timeout_at', '>', now())
            // Order produk jastip (jastip_toko_id NOT NULL) tidak boleh muncul
            // di board umum — hanya boleh diproses oleh pemilik toko via endpoint
            // khusus. scopeJastipBoard() di BoardApiController menyajikan order
            // ini secara terpisah ke pemilik toko.
            ->whereNull('jastip_toko_id')
            // Lazy expiry per kategori: kalau kategori.timeout_menit diisi,
            // saring order yang created_at + timeout_menit menit sudah lewat.
            // NULL timeout_menit = pakai default 1 menit (existing timeout_at behavior).
            ->where(function (Builder $sub) {
                $sub->whereDoesntHave('kategoriRef', function (Builder $k) {
                    // Kategori punya timeout_menit DAN sudah lewat → exclude
                    $k->whereNotNull('timeout_menit')
                      ->whereRaw('orders.created_at <= DATE_SUB(NOW(), INTERVAL kategoris.timeout_menit MINUTE)');
                });
            });
    }

    /* =========================================================================
     | Activity log
     | =======================================================================*/

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'zasha_id',
                'matched_at',
                'moderation_status',
                'flagged_reason',
                // Bidding (Tahap A)
                'harga_sepakat',
                'pin_confirmed_at',
                'batal_at',
                'batal_reason',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order');
    }
}
