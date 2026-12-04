<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Exports\ReportExport;
use App\Models\Setting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportExportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /**
     * Export laporan ke Excel.
     */
    public function excel(Request $request, string $type)
    {
        Gate::authorize('reports.export');

        $reportType = ReportType::from($type);
        $filters = $this->filtersFromRequest($request);

        $filename = 'laporan-'.$reportType->value.'-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new ReportExport($reportType, $filters, $this->reports->periodLabel($reportType, $filters)),
            $filename
        );
    }

    /**
     * Export laporan ke PDF (kop surat + tanda tangan).
     */
    public function pdf(Request $request, string $type)
    {
        Gate::authorize('reports.export');

        $reportType = ReportType::from($type);
        $filters = $this->filtersFromRequest($request);

        $pdf = Pdf::loadView('reports.pdf', [
            'type' => $reportType,
            'headings' => $reportType->headings(),
            'rows' => $this->reports->rows($reportType, $filters),
            'summary' => $this->reports->summary($reportType, $filters),
            'periodLabel' => $this->reports->periodLabel($reportType, $filters),
            'hospitalName' => Setting::hospitalName(),
            'printedAt' => now(),
            'printedBy' => $request->user()?->name,
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-'.$reportType->value.'-'.now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @return array{start?:?string,end?:?string,vehicle_id?:?int}
     */
    private function filtersFromRequest(Request $request): array
    {
        $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ], [
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        return [
            'start' => $request->input('start'),
            'end' => $request->input('end'),
            'vehicle_id' => $request->input('vehicle_id') ? (int) $request->input('vehicle_id') : null,
        ];
    }
}
