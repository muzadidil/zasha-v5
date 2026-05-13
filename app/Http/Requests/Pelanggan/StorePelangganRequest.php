<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi untuk membuat Pelanggan baru.
 *
 * Catatan: Kalau tier = 2, kolom KTP wajib diisi (lihat method rules()).
 */
class StorePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email:rfc', 'max:160', Rule::unique('pelanggans', 'email')],
            'hp'          => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/', Rule::unique('pelanggans', 'hp')],
            'password'    => ['required', 'string', 'min:8', 'max:60'],
            'tier'        => ['required', Rule::in([1, 2])],
            'status'      => ['required', Rule::in(['active', 'suspended'])],

            // KTP: wajib hanya jika tier 2; harus tepat 16 digit angka & unik
            'ktp_nik'     => [
                Rule::requiredIf(fn () => (int) $this->input('tier') === 2),
                'nullable',
                'string',
                'digits:16',
                Rule::unique('pelanggans', 'ktp_nik'),
            ],

            // Berkas verifikasi Tier 2
            'ktp_foto'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sim_foto'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'skck_foto'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_rumah'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'ktp_nik.digits'    => 'NIK KTP harus tepat 16 digit angka.',
            'ktp_nik.required'  => 'NIK KTP wajib diisi untuk Pelanggan Tier 2.',
            'hp.regex'          => 'Format nomor HP tidak valid.',
        ];
    }
}
