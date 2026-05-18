<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi posting order oleh pelanggan (form rebuild prototype React).
 *
 * Tidak memvalidasi field internal (status, zasha_id, komisi, dll) —
 * mereka di-set oleh OrderService, bukan input user.
 *
 * Field yang tidak lagi di-validate dari form (di-set di service):
 *  - metode_bayar / metode_bayar_detail  → default `cash`
 *  - is_fisik / is_luar_kota             → default true / false
 *  - lokasi_lat / lokasi_lng             → tidak diminta di form baru
 */
class StoreOrderRequest extends FormRequest
{
    /**
     * Metode bayar yang didukung (sumber kebenaran).
     *
     * Form posting baru tidak meminta metode_bayar — service set default `cash`.
     * Const ini tetap di-export karena UpdateOrderRequest & Filament admin
     * masih pakai untuk dropdown edit order.
     */
    public const METODE_BAYAR = [
        'cash',
        'transfer_bca',
        'transfer_bri',
        'transfer_mandiri',
        'transfer_bni',
        'dana',
        'ovo',
        'gopay',
        'shopeepay',
        'linkaja',
    ];

    /** Batas timeout per tipe urgensi (detik dari sekarang). */
    public const TIMEOUT_SINGKAT_MIN = 30;             // 30 detik
    public const TIMEOUT_SINGKAT_MAX = 3600;           // 1 jam
    public const TIMEOUT_PANJANG_MIN = 3600;           // 1 jam
    public const TIMEOUT_PANJANG_MAX = 30 * 24 * 3600; // 30 hari

    /** Batas budget (sesuai magic slider 10rb – 1jt). */
    public const BUDGET_MIN = 10_000;
    public const BUDGET_MAX = 1_000_000;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori_id'  => ['required', 'integer', 'exists:kategoris,id'],
            'title'        => ['required', 'string', 'min:4', 'max:100'],
            'deskripsi'    => ['required', 'string', 'min:5', 'max:1000'],
            'alamat_id'    => [
                'required',
                'integer',
                Rule::exists('pelanggan_alamats', 'id')
                    ->where('pelanggan_id', auth('pelanggan')->id()),
            ],
            'budget'       => ['required', 'numeric', 'min:'.self::BUDGET_MIN, 'max:'.self::BUDGET_MAX],

            // Rincian dikirim sebagai JSON string dari form. Validasi format
            // JSON-nya di service (decode), di sini cukup string nullable.
            'rincian'      => ['nullable', 'string'],

            'timeout_type' => ['required', Rule::in(['singkat', 'panjang'])],

            // Form kirim durasi detik (bukan timestamp absolut) — server hitung
            // timeout_at = now() + timeout_seconds. Cara ini eliminate clock skew
            // antara client/server + race condition saat user idle di form.
            // Singkat: 30 detik – 1 jam | Panjang: 1 jam – 30 hari
            'timeout_seconds' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $type = $this->input('timeout_type');

                    if ($type === 'singkat') {
                        if ($value < self::TIMEOUT_SINGKAT_MIN || $value > self::TIMEOUT_SINGKAT_MAX) {
                            return $fail('Urgensi singkat: 30 detik – 1 jam.');
                        }
                    }

                    if ($type === 'panjang') {
                        if ($value < self::TIMEOUT_PANJANG_MIN || $value > self::TIMEOUT_PANJANG_MAX) {
                            return $fail('Urgensi panjang: 1 jam – 30 hari.');
                        }
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.min'        => 'Judul terlalu pendek (minimal 4 karakter).',
            'title.max'        => 'Judul terlalu panjang (maksimal 100 karakter).',
            'deskripsi.min'    => 'Deskripsi terlalu pendek (minimal 5 karakter).',
            'alamat_id.required' => 'Pilih salah satu alamat tersimpan.',
            'alamat_id.exists'   => 'Alamat tidak ditemukan atau bukan milikmu.',
            'budget.min'       => 'Budget minimal Rp 10.000.',
            'budget.max'       => 'Budget maksimal Rp 1.000.000.',
            'timeout_seconds.required' => 'Atur batas waktu order dulu.',
            'timeout_seconds.integer'  => 'Format batas waktu tidak valid.',
        ];
    }
}
