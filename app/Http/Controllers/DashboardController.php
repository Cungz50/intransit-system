<?php

namespace App\Http\Controllers;

use App\Models\Intransit;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Intransit::query();

        // Simple search logic
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nonota', 'like', "%{$search}%")
                  ->orWhere('kdcab', 'like', "%{$search}%")
                  ->orWhere('nama_toko', 'like', "%{$search}%")
                  ->orWhere('nama_item', 'like', "%{$search}%");
            });
        }

        $data = $query->orderBy('tgl_kirim', 'desc')->paginate(20)->withQueryString();

        return view('dashboard', compact('data'));
    }

    /** @var array<string, string> */
    private const CABANG_NAMES = [
        'G001' => 'Jakarta 1 (G001)',
        'G026' => 'Tangerang 1 (G026)',
        'G033' => 'Tangerang 2 (G033)',
        'G107' => 'Parung (G107)',
        'G113' => 'Bogor 1 (G113)',
        'G117' => 'Bogor 2 (G117)',
        'G137' => 'Jakarta 2 (G137)',
        'G143' => 'Jambi (G143)',
        'G146' => 'G146 (G146)',
        'G157' => 'Lebak (G157)',
        'G165' => 'Bengkulu (G165)',
        'G174' => 'Ternate (G174)',
        'G236' => 'Sorong (G236)',
        'G237' => 'Kupang (G237)',
        'G260' => 'Bangka Belitung (G260)',
        'G263' => 'Jayapura (G263)',
        'G272' => 'Sumba (G272)',
        'G273' => 'G273 (G273)',
        'G283' => 'Merauke (G283)',
        'G295' => 'Sukabumi (G295)',
        'GI35' => 'GI35 (GI35)',
        'ISJM BSD' => 'ISJM BSD',
        'ISJM BT' => 'ISJM BT',
        'OBKS' => 'OBKS (OBKS)',
        'OCKL' => 'OCKL (OCKL)',
    ];

    private function cabangLabel(string $kdcab): string
    {
        return self::CABANG_NAMES[$kdcab] ?? $kdcab;
    }

    public function rekap(Request $request)
    {
        $year = $request->input('year', date('Y'));

        $years = Intransit::query()
            ->selectRaw('SUBSTR(tgl_kirim, 1, 4) as year')
            ->distinct()
            ->whereNotNull('tgl_kirim')
            ->orderBy('year', 'desc')
            ->pluck('year');

        if ($years->isEmpty()) {
            $years = collect([date('Y')]);
        }

        // Available cabang
        $allCabang = Intransit::query()
            ->select('kdcab')
            ->distinct()
            ->orderBy('kdcab')
            ->pluck('kdcab');

        $selectedCabang = $request->input('cabang', []);
        if (! is_array($selectedCabang)) {
            $selectedCabang = [$selectedCabang];
        }

        $query = Intransit::query()
            ->whereNotNull('tgl_kirim')
            ->where('tgl_kirim', 'like', "$year-%");

        if (! empty($selectedCabang)) {
            $query->whereIn('kdcab', $selectedCabang);
        }

        $records = $query->get(['kdcab', 'tgl_kirim', 'nilai_selisih', 'nonota']);

        $rekap = [];
        foreach ($records as $row) {
            $kd = trim($row->kdcab);
            $bulan = (int) date('n', strtotime($row->tgl_kirim));

            if (! isset($rekap[$kd])) {
                $rekap[$kd] = [
                    'kdcab' => $kd,
                    'cabang' => $this->cabangLabel($kd),
                    'months' => [],
                    'total_nilai' => 0,
                    'total_nota' => [],
                ];
                for ($i = 1; $i <= 12; $i++) {
                    $rekap[$kd]['months'][$i] = ['nilai' => 0, 'nota' => []];
                }
            }

            $rekap[$kd]['months'][$bulan]['nilai'] += $row->nilai_selisih;
            $rekap[$kd]['months'][$bulan]['nota'][$row->nonota] = true;

            $rekap[$kd]['total_nilai'] += $row->nilai_selisih;
            $rekap[$kd]['total_nota'][$row->nonota] = true;
        }

        foreach ($rekap as &$c) {
            foreach ($c['months'] as &$m) {
                $m['nota'] = count($m['nota']);
            }
            unset($m);
            $c['total_nota'] = count($c['total_nota']);
        }
        unset($c);

        $rekap = collect($rekap)->sortBy('cabang');

        $grandNilai = $rekap->sum('total_nilai');
        $grandNota = $rekap->sum('total_nota');
        $totalCabang = $rekap->count();

        $maxNilai = 1;
        foreach ($rekap as $r) {
            foreach ($r['months'] as $m) {
                if ($m['nilai'] > $maxNilai) {
                    $maxNilai = $m['nilai'];
                }
            }
        }

        return view('rekap', compact('rekap', 'year', 'years', 'allCabang', 'selectedCabang', 'grandNilai', 'grandNota', 'totalCabang', 'maxNilai'));
    }

    public function exportRekap(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $records = Intransit::where('tgl_kirim', 'like', "$year-%")
            ->get(['kdcab', 'tgl_kirim', 'nilai_selisih', 'nonota']);

        $rekap = [];
        foreach ($records as $row) {
            if (!$row->tgl_kirim) continue;
            $cabang = trim($row->kdcab);
            $bulan = (int) date('n', strtotime($row->tgl_kirim));
            if (!isset($rekap[$cabang])) {
                $rekap[$cabang] = [
                    'cabang' => $cabang,
                    'months' => array_fill(1, 12, ['nilai' => 0, 'nota' => []]),
                    'total_nilai' => 0,
                    'total_nota' => [],
                ];
            }
            $rekap[$cabang]['months'][$bulan]['nilai'] += $row->nilai_selisih;
            $rekap[$cabang]['months'][$bulan]['nota'][$row->nonota] = true;
            $rekap[$cabang]['total_nilai'] += $row->nilai_selisih;
            $rekap[$cabang]['total_nota'][$row->nonota] = true;
        }

        foreach ($rekap as &$c) {
            foreach ($c['months'] as &$m) {
                $m['nota'] = count($m['nota']);
            }
            unset($m);
            $c['total_nota'] = count($c['total_nota']);
        }
        unset($c);
        $rekap = collect($rekap)->sortBy('cabang');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("REKAP $year");

        // Styling
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
        ];
        
        $monthsColors = ['FF305496','FF305496','FF548235','FF548235','FFBF8F00','FFBF8F00','FFF4B084','FFF4B084','FFC65911','FFC65911','FFC00000','FFC00000'];

        $sheet->mergeCells('A1:AA1');
        $sheet->setCellValue('A1', "REKAP INTRANSIT & SELISIH BK | TAHUN $year");
        $sheet->getStyle('A1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Header Row 2 & 3
        $sheet->mergeCells('A2:A3');
        $sheet->setCellValue('A2', 'CABANG');
        $sheet->getStyle('A2:A3')->applyFromArray($headerStyle);

        $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $col = 2; // B
        foreach ($months as $i => $mon) {
            $c1 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $c2 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col+1);
            $sheet->mergeCells("{$c1}2:{$c2}2");
            $sheet->setCellValue("{$c1}2", $mon);
            
            $monthStyle = $headerStyle;
            $monthStyle['fill']['startColor']['argb'] = $monthsColors[$i];
            $sheet->getStyle("{$c1}2:{$c2}2")->applyFromArray($monthStyle);

            $sheet->setCellValue("{$c1}3", 'Nilai');
            $sheet->setCellValue("{$c2}3", 'Nota');
            $sheet->getStyle("{$c1}3:{$c2}3")->applyFromArray($monthStyle);
            $col += 2;
        }

        // Total columns
        $c1 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
        $c2 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col+1);
        $sheet->mergeCells("{$c1}2:{$c2}2");
        $sheet->setCellValue("{$c1}2", 'TOTAL');
        $sheet->getStyle("{$c1}2:{$c2}2")->applyFromArray($headerStyle);
        $sheet->setCellValue("{$c1}3", 'Total Nilai');
        $sheet->setCellValue("{$c2}3", 'Total Nota');
        $sheet->getStyle("{$c1}3:{$c2}3")->applyFromArray($headerStyle);

        // Data rows
        $rowIdx = 4;
        foreach ($rekap as $row) {
            $sheet->setCellValue("A{$rowIdx}", $row['cabang']);
            $col = 2;
            for ($month = 1; $month <= 12; $month++) {
                $c1 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                $c2 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col+1);
                
                $n = $row['months'][$month]['nilai'];
                $sheet->setCellValue("{$c1}{$rowIdx}", $n ? $n : '-');
                if ($n) $sheet->getStyle("{$c1}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                
                $nota = $row['months'][$month]['nota'];
                $sheet->setCellValue("{$c2}{$rowIdx}", $nota ? $nota : '-');
                $col += 2;
            }
            // Totals
            $c1 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $c2 = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col+1);
            $sheet->setCellValue("{$c1}{$rowIdx}", $row['total_nilai'] ? $row['total_nilai'] : '-');
            $sheet->getStyle("{$c1}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->setCellValue("{$c2}{$rowIdx}", $row['total_nota'] ? $row['total_nota'] : '-');
            $rowIdx++;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = "Rekap_Intransit_{$year}.xlsx";
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'. urlencode($filename).'"');
        $writer->save("php://output");
        exit;
    }
}
