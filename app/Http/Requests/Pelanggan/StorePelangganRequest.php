<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi untuk membuat Pelanggan baru.
 *
 * Batch 2: sistem Tier 1/2 + dokumen tier (KTP/SIM/SKCK/foto rumah) sudah
 * dihapus. Semua pelanggan setara, daftar = langsung bisa order.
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
            'status'      => ['required', Rule::in(['active', 'suspended'])],
        ];
    }

    public function messages(): array
    {
        return [
            'hp.regex' => 'Format nomor HP tidak valid.',
        ];
    }
}
