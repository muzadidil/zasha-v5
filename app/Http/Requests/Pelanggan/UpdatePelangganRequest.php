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
            'status'      => ['sometimes', 'required', Rule::in(['active', 'suspended'])],
        ];
    }
}
