<?php

namespace App\Http\Requests\Report;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pembuatan laporan pelanggaran.
 *
 * Validasi shape input. Validasi domain (target ada, self-report, duplikat)
 * tetap di ReportService.
 */
class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reporter_type' => ['required', Rule::in([Report::REPORTER_PELANGGAN, Report::REPORTER_ZASHA])],
            'reporter_id'   => ['required', 'integer', 'min:1'],
            'target_type'   => ['required', Rule::in([
                Report::TARGET_ORDER, Report::TARGET_RATING,
                Report::TARGET_PELANGGAN, Report::TARGET_ZASHA,
            ])],
            'target_id'     => ['required', 'integer', 'min:1'],
            'kategori'      => ['required', Rule::in(Report::KATEGORI_VALID)],
            'deskripsi'     => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'deskripsi.min' => 'Deskripsi terlalu pendek (minimal 10 karakter).',
        ];
    }
}
