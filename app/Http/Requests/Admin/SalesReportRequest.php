<?php

namespace App\Http\Requests\Admin;

use App\Support\SalesReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * VALIDASI PERIODE LAPORAN PENJUALAN (pemilik)
 *
 * Isian: from (tanggal awal) dan to (tanggal akhir), format YYYY-MM-DD.
 *  - Kalau kosong: awal bulan ini sampai hari ini.
 *  - Tanggal akhir tidak boleh sebelum tanggal awal.
 *  - Rentang maksimal 366 hari.
 */
class SalesReportRequest extends FormRequest
{
    /** Rentang terpanjang satu laporan, dalam hari. */
    private const MAX_DAYS = 366;

    /**
     * Kalau periodenya salah, kembali ke laporan bulan ini.
     *
     * @var string
     */
    protected $redirectRoute = 'admin.reports.index';

    /**
     * Isi periode bawaan kalau tanggal tidak dikirim.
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

    /**
     * Pengecekan tambahan: panjang rentang tanggal.
     */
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
