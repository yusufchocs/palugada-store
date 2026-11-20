<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DestroyOrderRequest extends FormRequest
{
    /**
     * The word the admin must type before an order is deleted.
     */
    public const CONFIRMATION_WORD = 'hapus';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'in:'.self::CONFIRMATION_WORD],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $prompt = 'Ketik "'.self::CONFIRMATION_WORD.'" untuk menghapus pesanan ini.';

        return [
            'confirmation.required' => $prompt,
            'confirmation.in' => $prompt,
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirmation' => mb_strtolower(trim((string) $this->input('confirmation', ''))),
        ]);
    }
}
