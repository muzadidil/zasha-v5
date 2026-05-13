<?php

namespace App\Http\Requests\Topup;

use App\Models\TopupRequest as TopupRequestModel;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi request topup dari zasha (path API publik / non-Filament).
 *
 * Validasi domain (status zasha, batas max saldo) tetap di TopupService.
 */
class StoreTopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'zasha_id' => ['required', 'integer', 'exists:zashas,id'],
            'amount'   => ['required', 'numeric', 'min:'.TopupRequestModel::MIN_AMOUNT, 'max:'.TopupRequestModel::MAX_SALDO],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Topup minimal Rp '.number_format(TopupRequestModel::MIN_AMOUNT, 0, ',', '.').'.',
            'amount.max' => 'Topup maksimal Rp '.number_format(TopupRequestModel::MAX_SALDO, 0, ',', '.').' per transaksi.',
        ];
    }
}
