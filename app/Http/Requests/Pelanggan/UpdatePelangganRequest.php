<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi untuk update Pelanggan.
 *
 * Aturan unique mengabaikan record yang sedang di-edit (pakai ignore id).
 */
class UpdatePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('pelanggan');

        return [
            'nama'        => ['sometimes', 'required', 'string', 'max:120'],
            'email'       => ['sometimes', 'required', 'email:rfc', 'max:160', Rule::unique('pelanggans', 'email')->ignore($id)],
            'hp'          => ['sometimes', 'required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/', Rule::unique('pelanggans', 'hp')->ignore($id)],
            'password'    => ['nullable', 'string', 'min:8', 'max:60'],
            'tier'        => ['sometimes', 'required', Rule::in([1, 2])],
            'status'      => ['sometimes', 'required', Rule::in(['active', 'suspended'])],

            'ktp_nik'     => [
                Rule::requiredIf(fn () => (int) $this->input('tier') === 2),
                'nullable',
                'string',
                'digits:16',
                Rule::unique('pelanggans', 'ktp_nik')->ignore($id),
            ],

            'ktp_foto'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sim_foto'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'skck_foto'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_rumah'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
