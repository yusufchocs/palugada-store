<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Support\SalesReport;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * LAPORAN PENJUALAN (khusus pemilik)
 *
 * URL: GET /admin/reports?from=2026-12-01&to=2026-12-31
 *
 * Tanggal diperiksa oleh SalesReportRequest (kalau kosong: awal bulan ini
 * sampai hari ini). Perhitungannya ada di App\Support\SalesReport.
 */
class SalesReportController extends Controller
{
    public function __invoke(SalesReportRequest $request): Response
    {
        $from = (string) $request->validated('from');
        $to = (string) $request->validated('to');
        $today = CarbonImmutable::now(SalesReport::timezone());
        $lastMonth = $today->subMonthNoOverflow();

        return Inertia::render('admin/reports/index', [
            'filters' => ['from' => $from, 'to' => $to],
            // Tombol pintas periode, dihitung menurut kalender toko (WITA).
            'periods' => [
                $this->period('Hari ini', $today, $today),
                $this->period('Bulan ini', $today->startOfMonth(), $today),
                $this->period('Bulan lalu', $lastMonth->startOfMonth(), $lastMonth->endOfMonth()),
            ],
            'report' => SalesReport::between($from, $to),
        ]);
    }

    /**
     * @return array{label: string, from: string, to: string}
     */
    private function period(string $label, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return ['label' => $label, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    }
}
