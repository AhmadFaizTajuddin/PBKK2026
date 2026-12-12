<?php

namespace App\Controllers\Admin;

use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Laporan dengan filter periode dan ekspor PDF / Excel (FR-061 s.d. FR-067).
 */
class ReportController extends AdminBaseController
{
    public function index(): string|ResponseInterface
    {
        $type = (string) $this->request->getGet('type') ?: 'sales';
        if (! isset(ReportService::TYPES[$type])) {
            $type = 'sales';
        }
        $filters = [
            'event_id' => (int) $this->request->getGet('event_id') ?: null,
            'from'     => $this->date($this->request->getGet('from')),
            'to'       => $this->date($this->request->getGet('to')),
        ];

        $report = (new ReportService())->build($type, $this->eventIds(), $filters);
        $format = (string) $this->request->getGet('format');

        if ($format === 'pdf' || $format === 'xlsx') {
            $this->audit('report.exported', "{$report['title']} ({$format})");
            $filename = 'laporan-' . $type . '-' . date('Ymd-His');

            return $format === 'pdf' ? $this->pdf($report, $filters, $filename) : $this->excel($report, $filters, $filename);
        }

        return $this->render('admin/reports/index', [
            'title'   => 'Laporan',
            'type'    => $type,
            'types'   => ReportService::TYPES,
            'report'  => $report,
            'filters' => $filters,
            'events'  => $this->eventOptions(),
        ]);
    }

    private function date($value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    private function periodLabel(array $f): string
    {
        if (! $f['from'] && ! $f['to']) {
            return 'Semua periode';
        }

        return ($f['from'] ? tanggal($f['from']) : '…') . ' s.d. ' . ($f['to'] ? tanggal($f['to']) : '…');
    }

    private function pdf(array $report, array $filters, string $filename): ResponseInterface
    {
        $html = view('pdf/report', [
            'report'  => $report,
            'period'  => $this->periodLabel($filters),
            'printed' => $this->user['name'],
        ]);
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', count($report['columns']) > 6 ? 'landscape' : 'portrait');
        $dompdf->render();

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.pdf"')
            ->setBody($dompdf->output());
    }

    private function excel(array $report, array $filters, string $filename): ResponseInterface
    {
        $sheet = ($book = new Spreadsheet())->getActiveSheet();
        $sheet->setTitle(mb_substr($report['title'], 0, 31));
        $sheet->setCellValue('A1', 'TIKETIN - ' . $report['title']);
        $sheet->setCellValue('A2', 'Periode: ' . $this->periodLabel($filters) . ' | Dicetak: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $keys = array_keys($report['columns']);
        $row  = 4;
        foreach (array_values($report['columns']) as $i => $label) {
            $sheet->setCellValue([$i + 1, $row], $label);
        }
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($keys));
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB('DBEAFE');

        foreach ($report['rows'] as $r) {
            $row++;
            foreach ($keys as $i => $k) {
                $v = $r[$k];
                // Hindari formula injection pada data teks.
                if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v)) {
                    $v = "'" . $v;
                }
                $sheet->setCellValue([$i + 1, $row], is_numeric($v) && ! preg_match('/^0\d/', (string) $v) ? $v + 0 : $v);
            }
        }
        if ($report['totals'] !== []) {
            $row++;
            $sheet->setCellValue([1, $row], 'TOTAL');
            foreach ($keys as $i => $k) {
                if (isset($report['totals'][$k])) {
                    $sheet->setCellValue([$i + 1, $row], $report['totals'][$k]);
                }
            }
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFont()->setBold(true);
        }
        foreach ($keys as $i => $k) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            if (in_array($k, $report['money'], true)) {
                $sheet->getStyle("{$col}5:{$col}{$row}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
            }
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        (new Xlsx($book))->save('php://output');
        $content = (string) ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '.xlsx"')
            ->setBody($content);
    }
}
