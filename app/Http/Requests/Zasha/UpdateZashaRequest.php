<?php

namespace App\Http\Requests\Zasha;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi update Zasha.
 *
 * Password jadi opsional (kosongkan = tidak diubah).
 * Aturan unique mengabaikan record yang sedang di-edit.
 */
class UpdateZashaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('zasha');

        return [
            'nama'              => ['sometimes', 'required', 'string', 'max:100'],
            'email'             => ['sometimes', 'required', 'email:rfc', 'max:160', Rule::unique('zashas', 'email')->ignore($id)],
            'hp'                => ['sometimes', 'required', 'string', 'min:10', 'max:15', 'regex:/^[0-9]+$/', Rule::unique('zashas', 'hp')->ignore($id)],
            'password'          => ['nullable', 'string', 'min:8', 'max:60'],
            'ktp_nik'           => ['sometimes', 'required', 'string', 'size:16', 'regex:/^[0-9]+$/', Rule::unique('zashas', 'ktp_nik')->ignore($id)],
            'device_fingerprint'=> ['nullable', 'string', 'max:255'],
            'status'            => ['sometimes', 'required', Rule::in(['pending', 'active', 'suspended', 'blacklisted'])],
            'suspended_reason'  => ['nullable', 'string', 'max:1000'],

            'ktp_foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'selfie_foto'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
