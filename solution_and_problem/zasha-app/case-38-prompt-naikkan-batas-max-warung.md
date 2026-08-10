# Case 38 — Naikkan Batas MAX_WARUNG dari 30 ke 1000

## Tugas

`app/Http/Controllers/Api/Mitra/WarungApiController.php` — ubah:
```php
public const MAX_WARUNG = 30;
```
jadi:
```php
public const MAX_WARUNG = 1000;
```

Web `WarungController.php` (Case 37) reuse konstanta ini
(`WarungApiController::MAX_WARUNG`) — otomatis ikut naik, TIDAK perlu
diubah terpisah. Tidak ada perubahan lain dibutuhkan (pesan error di
kedua sisi sudah dinamis pakai `self::MAX_WARUNG`/interpolasi, bukan
hardcode angka "30").

## Cara balas — WAJIB

Tulis ke `case-38-jawaban-naikkan-batas-max-warung.md` (folder sama),
commit hash. Update `solution_and_problem/README.md`.
