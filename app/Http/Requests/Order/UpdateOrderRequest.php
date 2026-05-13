<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi update Order (admin override).
 *
 * Admin boleh ubah status, moderation_status, dan beberapa metadata
 * untuk kebutuhan investigasi/koreksi. Pelanggan TIDAK boleh edit order
 * setelah matching (lihat MASTER SPEC § 7.5).
 */
class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori'             => ['sometimes', 'required', 'string', 'max:80'],
            'deskripsi'            => ['sometimes', 'required', 'string', 'min:10', 'max:1000'],
            'budget'                => ['sometimes', 'required', 'numeric', 'min:1000', 'max:50000000'],
            'alamat'                => ['sometimes', 'required', 'string', 'min:10', 'max:500'],
            'metode_bayar'          => ['sometimes', 'required', Rule::in(StoreOrderRequest::METODE_BAYAR)],

            'status'                => ['sometimes', 'required', Rule::in(['pending', 'diambil', 'selesai', 'expired', 'cancelled'])],
            'moderation_status'     => ['sometimes', 'required', Rule::in(['clean', 'review', 'blocked'])],
            'flagged_reason'        => ['nullable', 'string', 'max:1000'],

            'tier_required'         => ['sometimes', Rule::in(['1', '2'])],
            'is_fisik'              => ['nullable', 'boolean'],
            'is_malam'              => ['nullable', 'boolean'],
            'is_luar_kota'          => ['nullable', 'boolean'],
            'is_kategori_sensitif'  => ['nullable', 'boolean'],
        ];
    }
}
