<?php

namespace App\Exports;

use App\Enums\ReportType;
use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export satu jenis laporan ke Excel dengan kop laporan sederhana.
 */
class ReportExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array{start?:?string,end?:?string,vehicle_id?:?int}  $filters
     */
    public function __construct(
        public ReportType $type,
        public array $filters = [],
        public ?string $periodLabel = null,
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->rows($this->type, $this->filters);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->type->headings();
    }

    public function startCell(): string
    {
        // Baris 1-4 dipakai untuk kop, heading di baris 6.
        return 'A6';
    }

    public function title(): string
    {
        return mb_substr($this->type->label(), 0, 30);
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            6 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '047857'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $hospital = Setting::get(Setting::HOSPITAL_NAME, 'Rumah Sakit');

                $sheet->setCellValue('A1', 'SIMARGA — Sistem Manajemen Armada Garasi');
                $sheet->setCellValue('A2', $hospital);
                $sheet->setCellValue('A3', $this->type->label());
                $sheet->setCellValue('A4', 'Periode: '.($this->periodLabel ?? '-'));
                $sheet->setCellValue('A5', 'Dicetak: '.now()->translatedFormat('d/m/Y H:i'));

                $sheet->mergeCells('A1:'.$sheet->getHighestColumn().'1');
                $sheet->mergeCells('A2:'.$sheet->getHighestColumn().'2');
                $sheet->mergeCells('A3:'.$sheet->getHighestColumn().'3');

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);

                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                if ($highestRow >= 6) {
                    $sheet->getStyle('A6:'.$highestColumn.$highestRow)->applyFromArray([
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
                        ],
                    ]);
                }
            },
        ];
    }
}
