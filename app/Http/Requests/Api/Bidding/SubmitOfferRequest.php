<?php

namespace App\Http\Requests\Api\Bidding;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubmitOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;  // auth:sanctum_zasha + service guard
    }

    public function rules(): array
    {
        return [
            'harga_tawar' => ['required', 'integer', 'min:10000', 'max:10000000'],
            // Lokasi mitra saat menawar (mode lokasi operasional "dinamis").
            // Opsional — kalau absent, backend pakai alamat default mitra.
            'lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'lng'         => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'harga_tawar.required' => 'Harga tawar wajib diisi.',
            'harga_tawar.integer'  => 'Harga tawar harus angka bulat.',
            'harga_tawar.min'      => 'Harga tawar minimal Rp 10.000.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
