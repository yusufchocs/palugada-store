<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class DestroyProductRequest extends FormRequest
{
    /**
     * The word an admin types to confirm a permanent deletion.
     */
    public const CONFIRMATION_WORD = 'hapus';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirmation' => Str::lower(trim((string) $this->input('confirmation'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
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
        $message = 'Ketik "'.self::CONFIRMATION_WORD.'" untuk menghapus unit ini.';

        return [
            'confirmation.required' => $message,
            'confirmation.in' => $message,
        ];
    }
}
