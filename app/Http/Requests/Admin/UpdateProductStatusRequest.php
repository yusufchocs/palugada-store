<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * VALIDASI UBAH STATUS UNIT (pemilik)
 *
 * Status harus salah satu dari: AVAILABLE, BOOKING, SOLD.
 */
class UpdateProductStatusRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(UnitStatus::class)],
        ];
    }
}
