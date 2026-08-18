<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Zasha;
use App\Models\ZashaAlamat;
use App\Services\AvatarService;
use App\Services\KtpImageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Auth API untuk mitra (zasha) — mobile Flutter.
 *
 * Token Sanctum disertai ability `role:zasha`. Guard `auth:sanctum_zasha`
 * di route middleware memastikan token issued ke zasha tidak bisa dipakai
 * sebagai pelanggan (provider berbeda → reject otomatis).
 *
 * Register (mobile Flutter): collect NIK + alamat default + upload
 * KTP/selfie sekaligus, status `pending` sampai admin approve via Filament
 * (CLAUDE.md §5.1/§5.3). Skip OTP tetap berlaku — `hp_verified_at` = now.
 */
class ZashaAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'hp'          => ['required', 'string'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $zasha = Zasha::query()->where('hp', $request->input('hp'))->first();

        if (! $zasha || ! Hash::check((string) $request->input('password'), (string) $zasha->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        if ($zasha->isSuspended()) {
            return response()->json(['message' => 'Akun mitra ditangguhkan. Hubungi admin.'], 403);
        }

        if ($zasha->isBlacklisted()) {
            return response()->json(['message' => 'Akun mitra diblokir. Hubungi admin.'], 403);
        }

        // Pending (termasuk rejected, §5.3) TETAP boleh login — supaya app
        // bisa tampilkan layar "menunggu review" atau "upload ulang dokumen"
        // (endpoint dokumenUlang di bawah), bukan mentok di 403.
        $token = $zasha->createToken(
            (string) $request->input('device_name', 'mobile'),
            ['role:zasha']
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->presentUser($zasha),
        ]);
    }

    /**
     * Register mitra mobile. Mirror PelangganAuthController::register +
     * RegisterController::uploadDokumen (web flow) digabung jadi satu call —
     * app Flutter kirim semua field termasuk ktp_foto/selfie_foto sekaligus.
     *
     * KTP + selfie WAJIB diupload (CLAUDE.md §5.1/§5.3: verifikasi manual
     * admin). Status dibuat `pending` — SAMA seperti web flow, admin approve
     * via Filament sebelum mitra bisa ambil order (welcome bonus juga ikut
     * diaktifkan admin saat approve).
     *
     * Atomic: Zasha + ZashaAlamat default di-create dalam DB::transaction.
     * Kalau alamat fail, zasha gak ke-create (cegah orphan account tanpa
     * alamat — yang akan crash di Bidding offer presenter pas `alamatDefault`
     * dipakai untuk hitung jarak_km).
     */
    public function register(Request $request, KtpImageService $ktpImageService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama'        => ['required', 'string', 'min:3', 'max:100'],
            'hp'          => [
                'required',
                'string',
                'max:20',
                'regex:/^08[0-9]{8,13}$/',
                Rule::unique('zashas', 'hp')->whereNull('deleted_at'),
            ],
            'password'    => ['required', 'string', 'min:8', 'max:60'],
            'ktp_nik'     => [
                'required',
                'string',
                'size:16',
                'regex:/^[0-9]+$/',
                Rule::unique('zashas', 'ktp_nik')->whereNull('deleted_at'),
            ],
            'ktp_foto'    => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'selfie_foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'alamat'      => ['required', 'string', 'min:5', 'max:255'],
            'lokasi_lat'  => ['required', 'numeric', 'between:-90,90'],
            'lokasi_lng'  => ['required', 'numeric', 'between:-180,180'],
            'device_name'    => ['nullable', 'string', 'max:255'],
            'referral_code'  => ['nullable', 'string', 'max:16'],
            'golongan'       => ['nullable', 'string', Rule::in(array_keys(Zasha::GOLONGAN_OPTIONS))],
        ], [
            'nama.required'       => 'Nama wajib diisi.',
            'nama.min'            => 'Nama minimal 3 karakter.',
            'hp.required'         => 'Nomor HP wajib diisi.',
            'hp.regex'            => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'hp.unique'           => 'Nomor HP sudah terdaftar sebagai mitra.',
            'password.required'   => 'Password wajib diisi.',
            'password.min'        => 'Password minimal 8 karakter.',
            'ktp_nik.required'    => 'NIK KTP wajib diisi.',
            'ktp_nik.size'        => 'NIK harus 16 digit.',
            'ktp_nik.regex'       => 'NIK hanya boleh angka.',
            'ktp_nik.unique'      => 'NIK ini sudah terdaftar. 1 KTP = 1 akun mitra.',
            'ktp_foto.required'    => 'Foto KTP wajib diupload.',
            'ktp_foto.image'       => 'Foto KTP harus berupa gambar.',
            'ktp_foto.mimes'       => 'Format KTP: JPG/PNG/WEBP.',
            'ktp_foto.max'         => 'Foto KTP maksimal 10 MB.',
            'selfie_foto.required' => 'Foto selfie pegang KTP wajib diupload.',
            'selfie_foto.image'    => 'Foto selfie harus berupa gambar.',
            'selfie_foto.mimes'    => 'Format selfie: JPG/PNG/WEBP.',
            'selfie_foto.max'      => 'Foto selfie maksimal 10 MB.',
            'alamat.required'     => 'Alamat wajib diisi.',
            'alamat.min'          => 'Alamat minimal 5 karakter.',
            'lokasi_lat.required' => 'Koordinat lokasi wajib diisi (latitude).',
            'lokasi_lng.required' => 'Koordinat lokasi wajib diisi (longitude).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
        $zasha = DB::transaction(function () use ($request, $ktpImageService) {
            $zasha = Zasha::create([
                'nama'           => (string) $request->input('nama'),
                'hp'             => (string) $request->input('hp'),
                'ktp_nik'        => (string) $request->input('ktp_nik'),
                'password'       => Hash::make((string) $request->input('password')),
                // Sama seperti web flow: status pending sampai admin approve
                // KTP + selfie via Filament (CLAUDE.md §5.1/§5.3).
                'status'         => 'pending',
                // Pilihan mitra saat daftar (lihat Zasha::GOLONGAN_OPTIONS).
                // Default 'umum' dari kolom DB kalau field tidak dikirim
                // (klien lama/belum update). Admin tetap bisa override
                // manual di Filament ZashaResource kapan saja.
                'golongan'       => (string) $request->input('golongan', Zasha::GOLONGAN_UMUM),
                'hp_verified_at' => now(),
                'last_login_at'  => now(),
                // null kalau referral_code kosong/invalid → KomisiPayoutService
                // fallback ke systemUplineId (env SYSTEM_UPLINE_ZASHA_ID).
                'upline_id'      => Zasha::resolveUplineIdFromCode($request->input('referral_code')),
            ]);

            // Alamat default WAJIB di-set saat register supaya `alamatDefault`
            // relation gak null saat order bidding hitung jarak_km. Label
            // hardcoded 'Rumah' (schema NOT NULL, user MVP gak collect label).
            ZashaAlamat::create([
                'zasha_id'   => $zasha->id,
                'label'      => 'Rumah',
                'alamat'     => (string) $request->input('alamat'),
                'lokasi_lat' => (float) $request->input('lokasi_lat'),
                'lokasi_lng' => (float) $request->input('lokasi_lng'),
                'is_default' => true,
            ]);

            // Sama seperti RegisterController::uploadDokumen (web) — simpan
            // via medialibrary, compress ke webp.
            $zasha->addMediaFromString($ktpImageService->compress($request->file('ktp_foto')))
                ->usingFileName('ktp-' . $zasha->uuid . '.webp')
                ->toMediaCollection('ktp');

            $zasha->addMediaFromString($ktpImageService->compress($request->file('selfie_foto')))
                ->usingFileName('selfie-' . $zasha->uuid . '.webp')
                ->toMediaCollection('selfie');

            return $zasha;
        });
        } catch (QueryException $e) {
            // Race condition: validasi lolos tapi DB constraint duplicate entry terpicu
            // (SQLSTATE 23000 = integrity constraint violation — mencakup 1062 duplicate entry)
            if ($e->getCode() === '23000') {
                $msg = str_contains((string) $e->getMessage(), 'zashas_hp_unique') || str_contains((string) $e->getMessage(), "'hp'")
                    ? 'Nomor HP sudah terdaftar. Silakan login atau gunakan nomor lain.'
                    : 'NIK sudah terdaftar. Silakan login atau hubungi admin.';

                $field = str_contains((string) $e->getMessage(), 'zashas_hp_unique') || str_contains((string) $e->getMessage(), "'hp'")
                    ? 'hp'
                    : 'ktp_nik';

                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors'  => [$field => [$msg]],
                ], 422);
            }
            throw $e;
        }

        $token = $zasha->createToken(
            (string) $request->input('device_name', 'mobile'),
            ['role:zasha']
        )->plainTextToken;

        return response()->json([
            'message' => 'Pendaftaran berhasil! Dokumen kamu sedang direview admin. Maks 1x24 jam.',
            'token'   => $token,
            'user'    => $this->presentUser($zasha),
        ], 201);
    }

    /**
     * POST /v1/zasha/dokumen — upload ulang KTP + selfie setelah ditolak
     * admin (§5.3: "Reject → Beri alasan + mitra bisa upload ulang").
     * Auth wajib (sanctum_zasha) — dipanggil dari layar "Upload Ulang
     * Dokumen" yang app tampilkan saat `presentUser()` mengembalikan
     * `rejection_reason` terisi.
     */
    public function dokumenUlang(Request $request, KtpImageService $ktpImageService): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();

        if (! $zasha->isRejected()) {
            return response()->json([
                'message' => 'Upload ulang cuma untuk akun yang ditolak verifikasinya.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'ktp_foto'    => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'selfie_foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
        ], [
            'ktp_foto.required'    => 'Foto KTP wajib diupload.',
            'ktp_foto.image'       => 'Foto KTP harus berupa gambar.',
            'ktp_foto.mimes'       => 'Format KTP: JPG/PNG/WEBP.',
            'ktp_foto.max'         => 'Foto KTP maksimal 10 MB.',
            'selfie_foto.required' => 'Foto selfie pegang KTP wajib diupload.',
            'selfie_foto.image'    => 'Foto selfie harus berupa gambar.',
            'selfie_foto.mimes'    => 'Format selfie: JPG/PNG/WEBP.',
            'selfie_foto.max'      => 'Foto selfie maksimal 10 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $zasha->clearMediaCollection('ktp');
        $zasha->addMediaFromString($ktpImageService->compress($request->file('ktp_foto')))
            ->usingFileName('ktp-' . $zasha->uuid . '.webp')
            ->toMediaCollection('ktp');

        $zasha->clearMediaCollection('selfie');
        $zasha->addMediaFromString($ktpImageService->compress($request->file('selfie_foto')))
            ->usingFileName('selfie-' . $zasha->uuid . '.webp')
            ->toMediaCollection('selfie');

        // Kosongkan rejection_reason — balik ke antrian pending polos,
        // masuk lagi ke PendingZashaTable admin untuk direview ulang.
        $zasha->update(['rejection_reason' => null]);

        return response()->json([
            'message' => 'Dokumen berhasil diupload ulang. Menunggu review admin.',
            'user'    => $this->presentUser($zasha->fresh()),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->presentUser($request->user()),
        ]);
    }

    public function uploadAvatar(Request $request, AvatarService $avatarService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar.required' => 'Pilih foto dulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'avatar.max'      => 'Ukuran maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var Zasha $zasha */
        $zasha = $request->user();
        $path  = $avatarService->store($request->file('avatar'), $zasha->avatar);
        $zasha->update(['avatar' => $path]);

        return response()->json([
            'message'    => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $zasha->avatar_url,
        ]);
    }

    /**
     * PATCH /v1/zasha/status-online — toggle online/istirahat mitra.
     * Saat is_online=false, mitra dikecualikan dari FCM order baru
     * (lihat BiddingService::getMitraUntukNotifOrder).
     */
    public function toggleOnline(Request $request): JsonResponse
    {
        /** @var Zasha $zasha */
        $zasha = $request->user();
        $zasha->update(['is_online' => ! $zasha->is_online]);

        return response()->json(['is_online' => $zasha->is_online]);
    }

    /**
     * POST /v1/zasha/mitra/lokasi-operasi — mitra set sendiri lokasi
     * operasinya (`zashas.lokasi_lat/lokasi_lng`), independen dari order
     * bidding aktif.
     *
     * Sebelum endpoint ini ada, kolom ini HANYA terisi sebagai efek samping
     * `LocationTrackingController` (Flutter) saat mitra punya order bidding
     * status `sepakat` — mitra yang belum pernah dapat order lewat jalur itu
     * (mis. baru daftar, atau baru mau jadi kurir-talangan) selalu punya
     * lokasi kosong. Lokasi ini TIDAK LAGI jadi syarat kelayakan kandidat
     * kurir-talangan (`JastipKurirService::alasanTidakBoleh()` — filter
     * radius/lokasi dihapus 18 Agustus 2026, lihat catatan di sana), cuma
     * dipakai sebagai info jarak di papan kurir. Endpoint ini TIDAK
     * mengganti `LocationTrackingController` — itu tetap jalan seperti
     * biasa untuk live tracking selama order aktif.
     */
    public function updateLokasiOperasi(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'lokasi_lat' => ['required', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'lokasi_lat.required' => 'Koordinat lokasi wajib diisi (latitude).',
            'lokasi_lng.required' => 'Koordinat lokasi wajib diisi (longitude).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var Zasha $zasha */
        $zasha = $request->user();
        $zasha->update([
            'lokasi_lat' => (float) $request->input('lokasi_lat'),
            'lokasi_lng' => (float) $request->input('lokasi_lng'),
        ]);

        return response()->json([
            'message'    => 'Lokasi operasi berhasil disimpan.',
            'lokasi_lat' => (float) $zasha->lokasi_lat,
            'lokasi_lng' => (float) $zasha->lokasi_lng,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    /**
     * Bentuk payload user yang seragam.
     *
     * `saldo` = saldoTotal (komisi + utama) untuk backward-compat dengan
     * Flutter app yang baca single field. Breakdown per-wallet bisa ditambah
     * di iterasi berikut tanpa breaking change (additive field).
     */
    private function presentUser(Zasha $zasha): array
    {
        $komisi = (float) $zasha->walletKomisi()->balanceFloat;
        $utama  = (float) $zasha->walletUtama()->balanceFloat;

        // Alamat default (home base) dari tabel zasha_alamats — null kalau
        // mitra belum menyimpan alamat. Dipakai Flutter untuk Lokasi
        // Operasional (additive, defensif di sisi client).
        $alamat = $zasha->alamatDefault;

        // Pemilik toko jastip yang DIIZINKAN admin kelola produk. App mitra
        // pakai flag ini untuk menampilkan menu "Pesanan Toko" hanya ke
        // pemilik toko berizin (additive, defensif di sisi client).
        $punyaToko = (bool) ($zasha->jastipToko && $zasha->jastipToko->boleh_kelola_produk);

        return [
            'id'           => $zasha->id,
            'uuid'         => $zasha->uuid,
            'nama'         => $zasha->nama,
            'hp'           => $zasha->hp,
            'email'        => $zasha->email,
            'avatar_url'   => $zasha->avatar_url,
            'saldo'        => $komisi + $utama,
            'saldo_komisi' => $komisi,
            'saldo_utama'  => $utama,
            'rating_avg'   => (float) ($zasha->rating_avg ?? 0),
            'total_order'  => (int) ($zasha->total_order ?? 0),
            'role'         => 'zasha',
            // Status verifikasi (§5.3) — app pakai ini untuk routing layar:
            // active → normal; pending tanpa rejection_reason → "menunggu
            // review"; pending dengan rejection_reason (isRejected()) →
            // layar upload ulang dokumen, tampilkan reason-nya.
            'status'          => $zasha->status,
            'rejection_reason' => $zasha->isRejected() ? $zasha->rejection_reason : null,
            // Golongan mitra (umum|jastip) — app zasha_mitra pakai ini SEKALI
            // saat login untuk pilih root nav mana yang dipakai (papan+tab
            // beda total per golongan, lihat Zasha::GOLONGAN_OPTIONS).
            // Ditentukan admin, BUKAN toggle di app.
            'golongan'     => $zasha->golongan,
            // Status online/istirahat tersimpan server (toggle-online) —
            // dikirim di sini supaya app bisa sinkronkan switch UI ke nilai
            // server yang sebenarnya saat start/login. Sebelumnya field ini
            // absen dari payload, jadi app selalu mulai dari asumsi lokal
            // "online" (default in-memory) walau server masih menyimpan
            // false dari sesi sebelumnya — mitra ngira sudah online (switch
            // nyala) padahal tidak menerima FCM order baru sama sekali
            // (baru benar-benar online setelah tap toggle off→on manual).
            'is_online'    => (bool) $zasha->is_online,
            'punya_toko'   => $punyaToko,
            'toko_aktif'   => (bool) ($zasha->jastipToko?->is_aktif ?? false),
            'alamat'       => $alamat?->alamat,
            'lokasi_lat'   => $alamat?->lokasi_lat !== null ? (float) $alamat->lokasi_lat : null,
            'lokasi_lng'   => $alamat?->lokasi_lng !== null ? (float) $alamat->lokasi_lng : null,
            'created_at'   => $zasha->created_at?->toIso8601String(),
        ];
    }
}
