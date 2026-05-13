<?php

namespace App\Http\Requests\Zasha;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan Zasha baru.
 *
 * Berbeda dengan Pelanggan, KTP+selfie WAJIB sejak awal pendaftaran.
 * Status default = 'pending' (menunggu approve admin).
 */
class StoreZashaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'              => ['required', 'string', 'max:100'],
            'email'             => ['required', 'email:rfc', 'max:160', Rule::unique('zashas', 'email')],
            'hp'                => ['required', 'string', 'min:10', 'max:15', 'regex:/^[0-9]+$/', Rule::unique('zashas', 'hp')],
            'password'          => ['required', 'string', 'min:8', 'max:60'],
            'ktp_nik'           => ['required', 'string', 'size:16', 'regex:/^[0-9]+$/', Rule::unique('zashas', 'ktp_nik')],
            'device_fingerprint'=> ['nullable', 'string', 'max:255'],
            'status'            => ['required', Rule::in(['pending', 'active', 'suspended', 'blacklisted'])],

            // Media (validasi minimal — Filament handle upload via spatie)
            'ktp_foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'selfie_foto'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'hp.regex'      => 'Nomor HP hanya boleh angka.',
            'ktp_nik.size'  => 'NIK KTP harus tepat 16 digit.',
            'ktp_nik.regex' => 'NIK KTP hanya boleh angka.',
        ];
    }
}
