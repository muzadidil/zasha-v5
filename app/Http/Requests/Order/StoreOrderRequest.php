<?php

namespace App\Http\Requests\Order;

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
            'timeout_at'    => ['required', 'date', 'after:now'],

            // Optional hint dari client form
            'is_fisik'      => ['nullable', 'boolean'],
            'is_luar_kota'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'deskripsi.min'   => 'Deskripsi terlalu pendek (minimal 10 karakter).',
            'budget.min'      => 'Budget minimal Rp 1.000.',
            'timeout_at.after'=> 'Waktu timeout harus di masa depan.',
        ];
    }
}
