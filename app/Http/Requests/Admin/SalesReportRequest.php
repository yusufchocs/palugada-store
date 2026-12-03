<?php

namespace App\Http\Requests\Admin;

use App\Support\SalesReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SalesReportRequest extends FormRequest
{
    /** The longest period one report may cover, in days. */
    private const MAX_DAYS = 366;

    /**
     * A bad period returns to the report of the current month.
     *
     * @var string
     */
    protected $redirectRoute = 'admin.reports.index';

    /**
     * Without a period the report covers this month up to today.
     */
    protected function prepareForValidation(): void
    {
        $today = CarbonImmutable::now(SalesReport::timezone());

        $this->mergeIfMissing([
            'from' => $today->startOfMonth()->format('Y-m-d'),
            'to' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $days = CarbonImmutable::parse((string) $this->input('from'))
                ->diffInDays(CarbonImmutable::parse((string) $this->input('to'))) + 1;

            if ($days > self::MAX_DAYS) {
                $validator->errors()->add('to', 'Rentang laporan maksimal satu tahun.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date_format' => 'Tanggal awal tidak dikenali.',
            'to.date_format' => 'Tanggal akhir tidak dikenali.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
