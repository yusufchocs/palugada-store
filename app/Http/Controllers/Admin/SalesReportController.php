<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Support\SalesReport;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class SalesReportController extends Controller
{
    /**
     * The owner's sales report for a chosen period.
     */
    public function __invoke(SalesReportRequest $request): Response
    {
        $from = (string) $request->validated('from');
        $to = (string) $request->validated('to');
        $today = CarbonImmutable::now(SalesReport::timezone());

        return Inertia::render('admin/reports/index', [
            'filters' => ['from' => $from, 'to' => $to],
            // Shortcuts, worked out by the store's calendar.
            'periods' => [
                $this->period('Hari ini', $today, $today),
                $this->period('Bulan ini', $today->startOfMonth(), $today),
                $this->period('Bulan lalu', $today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()),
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
