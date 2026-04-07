<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadExcelRequest;
use App\Models\Intransit;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UploadController extends Controller
{
    public function index()
    {
        $stats = [
            'total' => Intransit::count(),
            'cabang' => Intransit::distinct('kdcab')->count(),
            'periode' => Intransit::selectRaw('MIN(tgl_kirim) as min, MAX(tgl_kirim) as max')->first(),
        ];

        return view('upload', compact('stats'));
    }

    public function store(UploadExcelRequest $request)
    {
        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, true, true);

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        // Skip header row
        array_shift($rows);

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $nonota = trim($row['E'] ?? '');
                if (empty($nonota))
                    continue;

                // Skip duplikat
                if (Intransit::where('nonota', $nonota)->exists()) {
                    $skipped++;
                    continue;
                }

                try {
                    $tgl = null;
                    if (!empty($row['G'])) {
                        try {
                            $tgl = Carbon::createFromFormat('d-F-Y', $row['G'])->format('Y-m-d');
                        } catch (\Exception $e) {
                            $tgl = Carbon::parse($row['G'])->format('Y-m-d');
                        }
                    }

                    Intransit::create([
                        'kdcab' => trim($row['B'] ?? ''),
                        'kdtk' => trim($row['C'] ?? ''),
                        'nama_toko' => trim($row['D'] ?? ''),
                        'nonota' => $nonota,
                        'jenis_masalah' => trim($row['F'] ?? ''),
                        'tgl_kirim' => $tgl,
                        'qty_sj' => (int) ($row['H'] ?? 0),
                        'nilai_sj' => (int) ($row['I'] ?? 0),
                        'no_btb' => trim($row['J'] ?? ''),
                        'qty_bpb' => (int) ($row['K'] ?? 0),
                        'nilai_btb' => (int) ($row['L'] ?? 0),
                        'qty_selisih' => (int) ($row['M'] ?? 0),
                        'nilai_selisih' => (int) ($row['N'] ?? 0),
                        'nama_item' => trim($row['O'] ?? ''),
                        'keterangan' => trim($row['P'] ?? ''),
                    ]);
                    $inserted++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 1) . ": " . $e->getMessage();
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }

        return back()->with([
            'success' => "Import selesai! $inserted data berhasil diimport.",
            'skipped' => $skipped ? "$skipped data dilewati (duplikat NONOTA)." : null,
            'import_errors' => $errors,
        ]);
    }
}