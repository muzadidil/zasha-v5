<?php

namespace App\Http\Requests\Order;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi posting order oleh pelanggan.
 *
 * Tidak memvalidasi field internal (status, zasha_id, komisi, dll) —
 * mereka di-set oleh OrderService, bukan input user.
 */
class StoreOrderRequest extends FormRequest
{
    /** Metode bayar yang didukung (sumber kebenaran). */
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
    public const TIMEOUT_SINGKAT_MIN = 30;           // 30 detik
    public const TIMEOUT_SINGKAT_MAX = 3600;         // 1 jam
    public const TIMEOUT_PANJANG_MIN = 3600;         // 1 jam
    public const TIMEOUT_PANJANG_MAX = 30 * 24 * 3600; // 30 hari

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori_id'   => ['required', 'integer', 'exists:kategoris,id'],
            'deskripsi'     => ['required', 'string', 'min:10', 'max:1000'],
            'budget'        => ['required', 'numeric', 'min:1000', 'max:50000000'],

            'alamat'        => ['required', 'string', 'min:10', 'max:500'],
            'lokasi_lat'    => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng'    => ['nullable', 'numeric', 'between:-180,180'],

            'metode_bayar'  => ['required', Rule::in(self::METODE_BAYAR)],
            'metode_bayar_detail' => ['nullable', 'array'],

            'timeout_type'  => ['required', Rule::in(['singkat', 'panjang'])],

            // Cross-validation: timeout_at harus sesuai dengan timeout_type.
            // Singkat: 30 detik – 1 jam | Panjang: 1 jam – 30 hari
            'timeout_at' => [
                'required',
                'date',
                'after:now',
                function ($attribute, $value, $fail) {
                    $seconds = now()->diffInSeconds(Carbon::parse($value), false);
                    $type    = $this->input('timeout_type');

                    if ($type === 'singkat') {
                        if ($seconds < self::TIMEOUT_SINGKAT_MIN) {
                            return $fail('Urgensi singkat: minimal 30 detik dari sekarang.');
                        }
                        if ($seconds > self::TIMEOUT_SINGKAT_MAX) {
                            return $fail('Urgensi singkat: maksimal 1 jam dari sekarang.');
                        }
                    }

                    if ($type === 'panjang') {
                        if ($seconds < self::TIMEOUT_PANJANG_MIN) {
                            return $fail('Urgensi panjang: minimal 1 jam dari sekarang.');
                        }
                        if ($seconds > self::TIMEOUT_PANJANG_MAX) {
                            return $fail('Urgensi panjang: maksimal 30 hari dari sekarang.');
                        }
                    }
                },
            ],

            // Optional hint dari client form
            'is_fisik'      => ['nullable', 'boolean'],
            'is_luar_kota'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'deskripsi.min'    => 'Deskripsi terlalu pendek (minimal 10 karakter).',
            'budget.min'       => 'Budget minimal Rp 1.000.',
            'timeout_at.after' => 'Waktu timeout harus di masa depan.',
        ];
    }
}