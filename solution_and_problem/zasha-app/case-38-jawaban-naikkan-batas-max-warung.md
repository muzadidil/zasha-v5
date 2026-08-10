# Case 38 — Jawaban: Naikkan Batas MAX_WARUNG dari 30 ke 1000

## Ringkasan

Satu baris diubah di `app/Http/Controllers/Api/Mitra/WarungApiController.php`:

```php
public const MAX_WARUNG = 1000; // sebelumnya 30
```

## Verifikasi tidak ada hardcode lain

Grep `MAX_WARUNG` + `30 warung` di seluruh codebase (di luar
dokumentasi historis case 37/38) — cuma 1 sumber kebenaran:
`WarungApiController::MAX_WARUNG`. Kedua sisi konsumen sudah dinamis:

- `WarungApiController` sendiri — `present()`/`store()` pakai
  `self::MAX_WARUNG`, pesan error interpolasi `'Maksimal ' .
  self::MAX_WARUNG . ' warung...'` (bukan angka literal).
- `App\Http\Controllers\Mitra\WarungController` (Case 37, web mitra) —
  `private const MAX_WARUNG = \...\WarungApiController::MAX_WARUNG;`,
  dipakai di `index()` (badge "x / max warung") dan `store()` (guard +
  pesan). Otomatis ikut naik ke 1000, **tidak diubah** sesuai instruksi
  prompt.

Tidak ada perubahan lain dibutuhkan.

## Commit

Commit hash: **`322e50c`** — `feat(warung): naikkan batas MAX_WARUNG
dari 30 ke 1000`
