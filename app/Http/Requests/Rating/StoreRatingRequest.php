<?php

namespace App\Http\Requests\Rating;

use App\Models\Rating;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan rating dari path API publik / non-Filament.
 *
 * Validasi domain (order harus selesai, peserta order, dll) tetap di
 * RatingService — FormRequest hanya validasi shape input.
 */
class StoreRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id'  => ['required', 'integer', 'exists:orders,id'],
            'from_type' => ['required', Rule::in([Rating::FROM_PELANGGAN, Rating::FROM_ZASHA])],
            'from_id'   => ['required', 'integer', 'min:1'],
            'to_type'   => ['required', Rule::in([Rating::TO_PELANGGAN, Rating::TO_ZASHA]), 'different:from_type'],
            'to_id'     => ['required', 'integer', 'min:1'],
            'bintang'   => ['required', 'integer', 'between:'.Rating::BINTANG_MIN.','.Rating::BINTANG_MAX],
            'komentar'  => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_type.different' => 'Tidak bisa rating diri sendiri (from_type harus berbeda dengan to_type).',
            'bintang.between'   => 'Bintang harus antara 1–5.',
        ];
    }
}
