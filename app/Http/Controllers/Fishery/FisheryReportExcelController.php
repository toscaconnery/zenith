<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryExpense;
use App\Models\FisheryHarvest;
use App\Models\FisheryHarvestItem;
use App\Models\FisheryPoolCycle;
use App\Models\FisheryPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\Response;

class FisheryReportExcelController extends Controller
{
    /** Row holding the report title. */
    private const TITLE_ROW = 5;

    /** Row holding the table header ("No.", "Hari/Tanggal", ...). */
    private const HEADER_ROW = 12;

    /** First row holding expense data. */
    private const FIRST_DATA_ROW = 13;

    /** Last column of the table ("X"). */
    private const LAST_COLUMN = 24;

    /** First column of the "Jumlah" (amount) block ("U"). */
    private const AMOUNT_FIRST_COLUMN = 21;

    /** Number of empty spacer rows above the title. */
    private const SPACER_ROWS = 4;

    /** Row heights (in points) taken from excel/Biaya.xlsx. */
    private const SPACER_ROW_HEIGHT = 9;

    private const TITLE_ROW_HEIGHT = 20.4;

    private const HEADER_ROW_HEIGHT = 31.5;

    private const DATA_ROW_HEIGHT = 16;

    private const DEFAULT_ROW_HEIGHT = 16.8;

    /** Roughly how many characters fit on a single line of the merged "Uraian" column. */
    private const DESCRIPTION_CHARS_PER_LINE = 40;

    /** Rupiah number format used by the reference workbook. */
    private const CURRENCY_FORMAT = '_-* #,##0_-;\-* #,##0_-;_-* "-"_-;_-@_-';

    /**
     * Column widths, matching excel/Biaya.xlsx. Only the leading column of each
     * merged group determines the visual width.
     *
     * @var array<string, float>
     */
    private const COLUMN_WIDTHS = [
        'A' => 6, 'B' => 4, 'C' => 4, 'D' => 4,
        'E' => 3, 'F' => 3, 'G' => 3, 'H' => 3, 'I' => 3,
        'J' => 4, 'K' => 4, 'L' => 4, 'M' => 4,
        'N' => 4, 'O' => 4, 'P' => 4, 'Q' => 4,
        'R' => 4, 'S' => 4, 'T' => 4,
        'U' => 4, 'V' => 4, 'W' => 4, 'X' => 4,
    ];

    /** Rows of the harvest ("PANEN") report sheet. */
    private const HARVEST_TITLE_ROW = 2;

    /** First row of the two-row header (rows 4-5). */
    private const HARVEST_HEADER_ROW = 4;

    /** First row holding harvest data. */
    private const HARVEST_FIRST_DATA_ROW = 6;

    /** Last column of the harvest table ("H"). */
    private const HARVEST_LAST_COLUMN = 8;

    /** One "timbang" equals this many kilograms (see resources/js/utils/converter.js). */
    private const HARVEST_KG_PER_TIMBANG = 45;

    /** Row heights (in points) taken from excel/Panen.xlsx. */
    private const HARVEST_TITLE_ROW_HEIGHT = 20.4;

    private const HARVEST_HEADER_FIRST_ROW_HEIGHT = 23.25;

    private const HARVEST_HEADER_SECOND_ROW_HEIGHT = 27.75;

    private const HARVEST_DATA_ROW_HEIGHT = 24.95;

    /** "Kg" number format used by excel/Panen.xlsx. */
    private const KG_FORMAT = '_(* #,##0_);_(* \(#,##0\);_(* "-"??_);_(@_)';

    /**
     * Column widths of the harvest report, matching excel/Panen.xlsx.
     *
     * @var array<string, float>
     */
    private const HARVEST_COLUMN_WIDTHS = [
        'A' => 5, 'B' => 19.71, 'C' => 21, 'D' => 4.57,
        'E' => 13.29, 'F' => 5.57, 'G' => 7.57, 'H' => 10.29,
    ];

    // ---------------------------------------------------------------------------
    // Recap Constants
    // ---------------------------------------------------------------------------
    //
    // Layout mirrors the "REKAP OK" tab of the template:
    //   F:H   NO. / KOLAM / SUMBER BIBIT
    //   I:U   BIAYA   (Uraian I:O, Volume P, Harga Q, Jumlah R:U)
    //   V:AF  PANEN   (Uraian V:Z, Volume AA, Harga AB, Jumlah AC:AF)
    //   AG:AI KEUNTUNGAN (Rp)
    //   AJ:AL FCR (%)
    
    private const RECAP_COLUMN_WIDTHS = [
        'A' => 5.7, 'B' => 5.1, 'C' => 13.9,
        'D' => 3.7, 'E' => 3.7, 'F' => 3.7, 'G' => 3.7, 'H' => 3.7, 'I' => 3.7, 'J' => 3.7,
        'K' => 8.1, 'L' => 10.3,
        'M' => 3.7, 'N' => 3.7, 'O' => 2.4, 'P' => 3.7,
        'Q' => 3.7, 'R' => 3.7, 'S' => 3.7, 'T' => 3.7, 'U' => 3.7,
        'V' => 8.0, 'W' => 8.7,
        'X' => 3.7, 'Y' => 3.7, 'Z' => 2.6, 'AA' => 3.7,
        'AB' => 8.7, 'AC' => 1.6, 'AD' => 14.0,
        'AE' => 11.9, 'AF' => 1.6, 'AG' => 7.6,
    ];
    
    private const RECAP_FIRST_COLUMN = 1;   // A
    private const RECAP_LAST_COLUMN = 33;   // AG
    private const RECAP_TITLE_ROW = 2;
    private const RECAP_HEADER_ROW = 6;
    private const RECAP_FIRST_DATA_ROW = 8;
    private const RECAP_MIN_BODY_ROWS = 5;  // the Keuntungan / FCR summary needs 5 rows
    
    private const RECAP_SPACER_ROW_HEIGHT = 9.75;
    private const RECAP_TITLE_ROW_HEIGHT = 17.6;
    private const RECAP_HEADER_FIRST_ROW_HEIGHT = 31.5;
    private const RECAP_HEADER_SECOND_ROW_HEIGHT = 18;
    private const RECAP_DATA_ROW_HEIGHT = 15.95;
    private const RECAP_TOTAL_ROW_HEIGHT = 21.95;
    
    private const RECAP_EXPENSE_CHARS_PER_LINE = 26; // Uraian I:O
    private const RECAP_HARVEST_CHARS_PER_LINE = 18; // Uraian V:Z
    
    private const RECAP_NUMBER_FORMAT = '_-* #,##0_-;\-* #,##0_-;_-* "-"_-;_-@_-';
    private const RECAP_QTY_FORMAT = '_-* #,##0.0_-;\-* #,##0.0_-;_-* "-"_-;_-@_-';

    // ---------------------------------------------------------------------------
    // End of Recap Constants
    // ---------------------------------------------------------------------------


    // ---------------------------------------------------------------------------
    // Summary ("Kesimpulan") Constants
    // ---------------------------------------------------------------------------

    private const SUMMARY_TITLE_ROW = 2;
    private const SUMMARY_PERIOD_ROW = 3;
    private const SUMMARY_HEADER_ROW = 6;
    private const SUMMARY_FIRST_DATA_ROW = 7;

    private const SUMMARY_SPACER_ROW_HEIGHT = 9.75;
    private const SUMMARY_TITLE_ROW_HEIGHT = 17.6;
    private const SUMMARY_HEADER_ROW_HEIGHT = 31.5;
    private const SUMMARY_DATA_ROW_HEIGHT = 15.95;
    private const SUMMARY_TOTAL_ROW_HEIGHT = 21.95;

    /** FCR percentage/number format used on the summary sheet. */
    private const SUMMARY_FCR_FORMAT = '0.00%';

    /**
     * Column widths of the summary sheet ("A".."G").
     *
     * @var array<string, float>
     */
    private const SUMMARY_COLUMN_WIDTHS = [
        'A' => 18, 'B' => 18, 'C' => 20, 'D' => 20,
        'E' => 20, 'F' => 20, 'G' => 10,
    ];

    // ---------------------------------------------------------------------------
    // End of Summary ("Kesimpulan") Constants
    // ---------------------------------------------------------------------------

    /**
     * Sheets of the combined workbook, in tab order: query key => sheet title.
     *
     * @var array<string, string>
     */
    private const REPORT_SHEETS = [
        'expense' => 'BIAYA',
        'harvest' => 'PANEN',
        'recap'   => 'REKAP',
        'summary' => 'KESIMPULAN',
    ];

    /**
     * Indonesian month names, indexed by the month number.
     *
     * @var array<int, string>
     */
    private const MONTH_NAMES_IDN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Stream a spreadsheet to the browser as an .xlsx download.
     */
    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $fileName): Response
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new XlsxWriter($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function notFoundResponse(string $message): Response
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 404);
    }

    private function invalidSheetsResponse(): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Parameter sheets tidak valid. Gunakan: '.implode(', ', array_keys(self::REPORT_SHEETS)).'.',
        ], 422);
    }

    /**
     * Number format for a Volume cell, as short as possible: thousands separator,
     * and only the decimals the value really has (50000 => 50,000; 3 => 3; 2.5 => 2.5).
     * One fixed Excel format can't do this, so it is chosen per value.
     */
    private function recapQuantityFormat(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        $dot = strpos($text, '.');
        $decimals = $dot === false ? 0 : strlen($text) - $dot - 1;
    
        return $decimals > 0 ? '#,##0.'.str_repeat('0', $decimals) : '#,##0';
    }

    /**
     * "PERIODE PEMELIHARAAN BULAN NOVEMBER 2025 S.D JUNI 2026": earliest seed date
     * to latest harvest date (falls back to the latest cycle end date).
     *
     * @param  Collection<int, FisheryPoolCycle>  $cycles
     */
    private function recapPeriodLabel(Collection $cycles): string
    {
        $start = $cycles->pluck('seed_date')->filter()->min();
    
        $end = $cycles
            ->flatMap(fn ($cycle) => $cycle->harvests->flatMap(fn ($harvest) => $harvest->harvestItems))
            ->pluck('harvest_date')
            ->filter()
            ->max()
            ?? $cycles->pluck('end_date')->filter()->max();
    
        if (! $start) {
            return 'PERIODE PEMELIHARAAN';
        }
    
        $month = fn ($date) => mb_strtoupper($date->copy()->locale('id')->translatedFormat('F Y'));
    
        return 'PERIODE PEMELIHARAAN BULAN '.$month($start).($end ? ' S.D '.$month($end) : '');
    }

    /**
     * Total feed (pelet) used by a cycle, in Kg, for the FCR block.
     *
     * TODO: depends on how the feed is modelled (`expenses.feed`). Fill this in
     * once the FisheryFeed model is known; until then FCR shows 0.
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     */
    private function recapFeedKg(Collection $expenses): float
    {
        $feedskg = $expenses
            ->filter(function ($value, $key) {
                return $value->category === 'pakan';
            })
            ->reduce(function($carry, $item) {
                return $carry + ($item->feed->weight * $item->volume);
            }, 0);
        return $feedskg;
    }

    public function checkExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with([
                'harvests.harvestItems',
                'expenses.feed',
            ])
            ->whereKey($cycleId)
            ->first();
    
        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }
    
        $cycles = collect([$cycle]);

        $feedKg = $this->recapFeedKg($cycle->expenses);

        return response()->json([
            'success' => true,
            'cycle' => $cycle,
            'feedkg' => $feedKg,
            // 'data' => [
            //     // 'expenses' => $expenses,
            // ],
        ]);   
    }


    /**
     * Download ONE workbook with the BIAYA, PANEN, REKAP and KESIMPULAN sheets for a
     * fishery pool cycle owned by the authenticated user.
     *
     * Optional: ?sheets=expense,harvest,recap,summary  (any subset, default = all four)
     *
     * URL: GET /v1/fishery/report/excel/all/{cycleId}
     */
    public function combinedExcelReport(Request $request, int $cycleId): Response
    {
        $sheets = $this->requestedSheets($request);

        if ($sheets === []) {
            return $this->invalidSheetsResponse();
        }

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with([
                'expenses.feed',
                'harvests.harvestItems',
            ])
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return $this->notFoundResponse('Siklus tidak ditemukan.');
        }

        $spreadsheet = $this->buildCombinedWorkbook(
            collect([$cycle]),
            $request->user()->name ?: 'ADMIN',
            $sheets,
        );

        return $this->streamSpreadsheet($spreadsheet, "Laporan {$cycle->label}.xlsx");
    }

    /**
     * Build one workbook holding the requested report sheets, in the fixed tab order of
     * REPORT_SHEETS, each drawn by the same builder the single-report endpoints use.
     *
     * Expects cycles with `expenses.feed` and `harvests.harvestItems` eager loaded.
     *
     * @param  Collection<int, FisheryPoolCycle>  $cycles
     * @param  array<int, string>  $sheets  keys of REPORT_SHEETS
     */
    private function buildCombinedWorkbook(Collection $cycles, string $userName, array $sheets): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;

        foreach (array_values($sheets) as $position => $key) {
            // A new Spreadsheet already has one (empty) sheet; reuse it for the first tab.
            $sheet = $position === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();

            $sheet->setTitle(self::REPORT_SHEETS[$key]);

            match ($key) {
                'expense' => $this->buildExpenseSheet($sheet, $cycles, $userName),
                'harvest' => $this->buildHarvestsSheet($sheet, $cycles),
                'recap'   => $this->buildRecapSheet($sheet, $cycles, $this->recapPeriodLabel($cycles)),
                'summary' => $this->buildSummarySheet($sheet, $cycles),
            };
        }

        // Open on the first tab.
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Read ?sheets=expense,recap into a list of REPORT_SHEETS keys. No parameter means
     * all four. The result always follows the canonical tab order, whatever order the
     * caller wrote, and unknown names are ignored (an empty result means nothing valid).
     *
     * @return array<int, string>
     */
    private function requestedSheets(Request $request): array
    {
        $raw = $request->query('sheets');

        if (! is_string($raw) || trim($raw) === '') {
            return array_keys(self::REPORT_SHEETS);
        }

        $wanted = array_map('trim', explode(',', strtolower($raw)));

        return array_values(array_filter(
            array_keys(self::REPORT_SHEETS),
            fn (string $key): bool => in_array($key, $wanted, true),
        ));
    }

    /**
     * Download ONE workbook with the BIAYA, PANEN, REKAP and KESIMPULAN sheets for a
     * fishery period.
     *
     * Optional: ?sheets=expense,harvest,recap,summary  (any subset, default = all four)
     *
     * URL: GET /v1/fishery/report/excel/period/all/{periodId}
     */
    public function periodCombinedExcelReport(Request $request, int $periodId): Response
    {
        $sheets = $this->requestedSheets($request);

        if ($sheets === []) {
            return $this->invalidSheetsResponse();
        }

        $period = FisheryPeriod::with([
                'poolCycles.expenses.feed',
                'poolCycles.harvests.harvestItems',
            ])
            ->whereKey($periodId)
            ->first();

        if (! $period) {
            return $this->notFoundResponse('Periode tidak ditemukan.');
        }

        $spreadsheet = $this->buildCombinedWorkbook(
            $period->poolCycles->values(),
            $request->user()->name ?: 'ADMIN',
            $sheets,
        );

        return $this->streamSpreadsheet($spreadsheet, "Laporan Periode {$period->label}.xlsx");
    }


    
    /**
     * Download an XLSX expense (biaya) report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/expense/{cycleId}
     */
    public function expenseExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with('expenses')
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BIAYA');

        $this->buildExpenseSheet($sheet, collect([$cycle]), $request->user()->name ?: 'ADMIN');

        $fileName = "Laporan_Biaya {$cycle->label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX harvest (panen) report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/harvest/{cycleId}
     */
    public function harvestExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with([
                'pool',
                'harvests',
                'harvests.harvestItems',
                'expenses',
            ])
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PANEN');

        $label = $cycle->label;

        $this->buildHarvestsSheet($sheet, collect([$cycle]));

        $fileName = "Panen {$label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX recap (rekap) report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/recap/{cycleId}
     */
    public function recapExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with([
                'harvests.harvestItems',
                'expenses',
            ])
            ->whereKey($cycleId)
            ->first();
    
        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }
    
        $cycles = collect([$cycle]);
    
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('REKAP DETAIL');
    
        $this->buildRecapSheet($sheet, $cycles, $this->recapPeriodLabel($cycles));
    
        $fileName = "Rekap {$cycle->label}.xlsx";
    
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
    
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX summary ("Kesimpulan") report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/summary/{cycleId}
     */
    public function summaryExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with([
                'expenses.feed',
                'harvests.harvestItems',
            ])
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $cycles = collect([$cycle]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kesimpulan');

        $this->buildSummarySheet($sheet, $cycles);

        $fileName = "Kesimpulan {$cycle->label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX expense (biaya) report for a fishery period
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/period/expense/{periodId}
     */
    public function periodExpenseExcelReport(Request $request, int $periodId): Response
    {
        $period = FisheryPeriod::with([
                'periodCycles',
                'poolCycles.expenses',
            ])
            ->whereKey($periodId)
            ->first();

        if (! $period) {
            return response()->json([
                'success' => false,
                'message' => 'Periode tidak ditemukan.',
            ], 404);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BIAYA');

        $this->buildExpenseSheet($sheet, $period->poolCycles, $request->user()->name ?: 'ADMIN');

        $fileName = "Laporan_Biaya_Periode.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX harvest (panen) report for a fishery period
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/period/harvest/{periodId}
     */
    public function periodHarvestExcelReport(Request $request, int $periodId): Response
    {
        $period = FisheryPeriod::with([
                'periodCycles',
                'poolCycles.expenses.feed',
                'poolCycles.harvests',
                'poolCycles.harvests.harvestItems',
            ])
            ->whereKey($periodId)
            ->first();

        if (! $period) {
            return response()->json([
                'success' => false,
                'message' => 'Periode tidak ditemukan.',
            ], 404);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PANEN');

        $this->buildHarvestsSheet($sheet, $period->poolCycles);

        $fileName = "Panen Periode.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX recap (rekap) report for a fishery period
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/period/recap/{periodId}
     */
    public function periodRecapExcelReport(Request $request, int $periodId): Response
    {
        $period = FisheryPeriod::with([
                'periodCycles',
                'poolCycles.expenses.feed',
                'poolCycles.harvests',
                'poolCycles.harvests.harvestItems',
            ])
            ->whereKey($periodId)
            ->first();

        if (! $period) {
            return response()->json([
                'success' => false,
                'message' => 'Periode tidak ditemukan.',
            ], 404);
        }
    
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('REKAP PERIODE');

        $this->buildRecapSheet($sheet, $period->poolCycles, $this->recapPeriodLabel($period->poolCycles));
    
        $fileName = "Rekap Periode.xlsx";
    
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
    
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download an XLSX summary ("Kesimpulan") report for a fishery period
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/period/summary/{periodId}
     */
    public function periodSummaryExcelReport(Request $request, int $periodId): Response
    {
        $period = FisheryPeriod::with([
                'poolCycles.expenses.feed',
                'poolCycles.harvests.harvestItems',
            ])
            ->whereKey($periodId)
            ->first();

        if (! $period) {
            return response()->json([
                'success' => false,
                'message' => 'Periode tidak ditemukan.',
            ], 404);
        }

        $cycles = $period->poolCycles->values();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kesimpulan');

        $this->buildSummarySheet($sheet, $cycles);

        $fileName = "Kesimpulan Periode {$period->label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * The weight (kg) of all the feed that was bought for a cycle. A sack of feed
     * weighs as much as its fishery feed record says; a feed expense without a
     * known sack weight counts its volume as kilograms.
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     */
    private function profitFeedKg(Collection $expenses): float
    {
        $feedKg = 0.0;

        foreach ($expenses as $expense) {
            if ($expense->category !== 'pakan') {
                continue;
            }

            $sackWeight = (float) ($expense->feed?->weight ?? 0);

            $feedKg += (float) $expense->volume * ($sackWeight > 0 ? $sackWeight : 1);
        }

        return $feedKg;
    }

    /**
     * Draw the "BIAYA" worksheet: one expense table per pool cycle, each on its own page.
     *
     * Expects FisheryPoolCycle models with `expenses` eager loaded:
     *   FisheryPoolCycle::with('expenses')
     *
     * The layout, fonts, number formats and — most visibly — the borders mirror
     * excel/Biaya.xlsx, the workbook produced by the original Node/ExcelJS
     * implementation of this report.
     *
     * @param  Collection<int, FisheryPoolCycle>  $cycles
     */
    private function buildExpenseSheet(Worksheet $sheet, Collection $cycles, string $userName): void
    {
        // --- Sheet-wide settings, once ---
        foreach (self::COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(self::DEFAULT_ROW_HEIGHT);

        // $offset shifts every fixed row constant down, so the first table keeps the
        // original layout and each next table starts on the row after the previous one.
        $offset = 0;
        $lastRow = 1;
        $cycles = $cycles->values();

        foreach ($cycles as $i => $cycle) {
            $expenses = $cycle->expenses->sortBy('id')->values();

            $lastRow = $this->buildExpenseTable(
                $sheet,
                (string) $cycle->label,
                $cycle->seed_date,
                $expenses,
                $userName,
                $offset,
            );

            if ($i < $cycles->count() - 1) {
                // Each cycle starts on its own printed page. Remove if not wanted.
                $sheet->setBreak('A'.$lastRow, Worksheet::BREAK_ROW);

                $offset = $lastRow;
            }
        }

        // --- Page setup, once, after all tables ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:X'.max(50, $lastRow + 2))
            ->setHorizontalCentered(true);

        $sheet->getPageMargins()
            ->setLeft(0.3)
            ->setRight(0.3)
            ->setTop(0.4)
            ->setBottom(0.4)
            ->setHeader(0.2)
            ->setFooter(0.2);

        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
    }


    /**
     * Build the harvest sheet: one table per cycle, stacked vertically.
     *
     * Expects FisheryPoolCycle models with harvests.harvestItems eager loaded:
     *   FisheryPoolCycle::with('harvests.harvestItems')
     */
    private function buildHarvestsSheet(Worksheet $sheet, Collection $cycles): void
    {
        // --- Column widths & default row height (sheet-wide, once) ---
        foreach (self::HARVEST_COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getDefaultRowDimension()->setRowHeight(15);

        // $offset shifts the fixed row constants so the first table keeps the
        // original layout and every next table is placed below the previous one.
        $offset = 0;
        $lastRow = self::HARVEST_FIRST_DATA_ROW;
        $tableGap = 2; // blank rows between tables

        $cycles = $cycles->values();

        foreach ($cycles as $i => $cycle) {
            // Each cycle's own label; falls back to the passed $cycleLabel if empty.
            $label = $cycle->label;

            // harvest_date lives on the item, so flatten harvests -> harvestItems
            // and order the rows by the item's date.
            $rows = $cycle->harvests
                ->flatMap(fn ($harvest) => $harvest->harvestItems)
                ->sortBy('harvest_date')
                ->values()
                ->map(fn ($item) => [
                    'date'        => $item->harvest_date,
                    'name'        => $item->name,
                    'scale_count' => (float) $item->scale_count,
                    'extra_kg'    => (float) $item->extra_kg,
                ]);

            $lastRow = $this->buildHarvestTable($sheet, (string) $label, $rows, $offset);

            if ($i < $cycles->count() - 1) {
                // Optional: start each cycle on its own printed page. Remove if not wanted.
                $sheet->setBreak('A'.$lastRow, Worksheet::BREAK_ROW);

                $offset = $lastRow + $tableGap - self::HARVEST_TITLE_ROW + 1;
            }
        }

        // --- Page setup (once, after all tables) ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:H'.($lastRow + 2))
            ->setHorizontalCentered(true);

        $sheet->getPageMargins()
            ->setLeft(0.3)
            ->setRight(0.3)
            ->setTop(0.4)
            ->setBottom(0.4)
            ->setHeader(0.2)
            ->setFooter(0.2);

        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
    } 

    /**
     * Draw the "REKAP DETAIL" worksheet: one recap table per pool cycle, each on
     * its own page. Mirrors the "REKAP OK" tab of the template workbook.
     *
     * Expects FisheryPoolCycle models with `expenses` and `harvests.harvestItems`
     * eager loaded.
     *
     * @param  Collection<int, FisheryPoolCycle>  $cycles
     */
    private function buildRecapSheet(Worksheet $sheet, Collection $cycles, string $periodLabel): void
    {
        // --- Sheet-wide settings, once ---
        foreach (self::RECAP_COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    
        $sheet->getDefaultRowDimension()->setRowHeight(15);
    
        // $offset shifts the fixed row constants so the first table keeps the template
        // layout and every next table starts on the row after the previous one.
        $offset = 0;
        $lastRow = 1;
        $cycles = $cycles->values();
    
        foreach ($cycles as $i => $cycle) {
            $lastRow = $this->buildRecapTable(
                $sheet,
                $cycle,
                $cycle->expenses->sortBy('id')->values(),
                $cycle->harvests->sortBy('id')->values(),
                $i + 1,
                $periodLabel,
                $offset,
            );
    
            if ($i < $cycles->count() - 1) {
                // Each cycle starts on its own printed page. Remove if not wanted.
                $sheet->setBreak('A'.($lastRow + 1), Worksheet::BREAK_ROW);
    
                $offset = $lastRow + 1;
            }
        }
    
        // --- Page setup, once, after all tables ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:AG'.($lastRow + 1))
            ->setHorizontalCentered(true);
    
        $sheet->getPageMargins()
            ->setLeft(0.3)
            ->setRight(0.3)
            ->setTop(0.4)
            ->setBottom(0.4)
            ->setHeader(0.2)
            ->setFooter(0.2);
    
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
    }

    /**
     * Draw the "Kesimpulan" worksheet: one row per pool cycle with its feed,
     * expenses, harvest, profit and FCR, mirroring the "REKAP 2" tab of the
     * template workbook. When $periodLabel is given the sheet gets a period
     * title line and a grand-total row.
     *
     * Expects FisheryPoolCycle models with `expenses.feed` and
     * `harvests.harvestItems` eager loaded.
     *
     * @param  Collection<int, FisheryPoolCycle>  $cycles
     */
    private function buildSummarySheet(Worksheet $sheet, Collection $cycles): void
    {
        $medium = ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FF000000']];
        $thin   = ['borderStyle' => Border::BORDER_THIN,   'color' => ['rgb' => 'FF000000']];
        $hair   = ['borderStyle' => Border::BORDER_HAIR,   'color' => ['rgb' => 'FF000000']];

        // --- Column widths & default row height (sheet-wide, once) ---
        foreach (self::SUMMARY_COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getDefaultRowDimension()->setRowHeight(15);

        $cycles = $cycles->values();
        $cycleCount = max(1, $cycles->count());

        $titleRow  = self::SUMMARY_TITLE_ROW;
        $periodRow = self::SUMMARY_PERIOD_ROW;
        $headerRow = self::SUMMARY_HEADER_ROW;
        $firstRow  = self::SUMMARY_FIRST_DATA_ROW;
        $lastRow   = $firstRow + $cycleCount - 1;

        $hasTotal = $cycles->count() > 1;
        $totalRow  = $lastRow + 1;

        // --- Spacer + period ---
        $sheet->getRowDimension(1)->setRowHeight(self::SUMMARY_SPACER_ROW_HEIGHT);
        $sheet->getRowDimension($periodRow)->setRowHeight(self::SUMMARY_TITLE_ROW_HEIGHT);

        $periodRange = "A{$periodRow}:G{$periodRow}";

        $sheet->mergeCells($periodRange);
        $sheet->setCellValue("A{$periodRow}", $this->recapPeriodLabel($cycles));

        $sheet->getStyle($periodRange)->getFont()->setName('Arial')->setSize(12)->setBold(true);
        $sheet->getStyle($periodRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // --- Header row ---
        $sheet->getRowDimension($headerRow)->setRowHeight(self::SUMMARY_HEADER_ROW_HEIGHT);

        $headers = [
            'A' => 'KOLAM',
            'B' => 'JUMLAH PAKAN (Kg)',
            'C' => 'JUMLAH BIAYA (Rp.)',
            'D' => 'JUMLAH PANEN (Kg)',
            'E' => 'NILAI PANEN (Rp.)',
            'F' => 'KEUNTUNGAN (Rp.)',
            'G' => 'FCR',
        ];

        foreach ($headers as $column => $label) {
            $sheet->setCellValue("{$column}{$headerRow}", $label);
        }

        $headerRange = "A{$headerRow}:G{$headerRow}";
        $sheet->getStyle($headerRange)->getFont()->setName('Arial')->setSize(11)->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // --- Data rows ---
        foreach ($cycles as $index => $cycle) {
            $rowNo = $firstRow + $index;

            $totals = $this->summaryCycleTotals($cycle);

            $sheet->getRowDimension($rowNo)->setRowHeight(self::SUMMARY_DATA_ROW_HEIGHT);

            $sheet->setCellValue("A{$rowNo}", (string) $cycle->label);
            $sheet->setCellValue("B{$rowNo}", $totals['feed_kg']);
            $sheet->setCellValue("C{$rowNo}", $totals['expense']);
            $sheet->setCellValue("D{$rowNo}", $totals['harvest_kg']);
            $sheet->setCellValue("E{$rowNo}", $totals['harvest_value']);
            $sheet->setCellValue("F{$rowNo}", $totals['profit']);
            $sheet->setCellValue("G{$rowNo}", $totals['fcr']);

            $range = "A{$rowNo}:G{$rowNo}";
            $sheet->getStyle($range)->getFont()->setName('Arial')->setSize(11);
            $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->getStyle("A{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$rowNo}:F{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("B{$rowNo}:F{$rowNo}")->getNumberFormat()->setFormatCode(self::RECAP_NUMBER_FORMAT);
            $sheet->getStyle("G{$rowNo}")->getNumberFormat()->setFormatCode(self::SUMMARY_FCR_FORMAT);
        }

        // If there are no cycles at all, still reserve the row so the total row below is sane.
        if ($cycles->isEmpty()) {
            $sheet->getRowDimension($firstRow)->setRowHeight(self::SUMMARY_DATA_ROW_HEIGHT);
        }

        // --- Grand-total row (period version only) ---
        if ($hasTotal) {
            $sheet->getRowDimension($totalRow)->setRowHeight(self::SUMMARY_TOTAL_ROW_HEIGHT);

            $sheet->setCellValue("A{$totalRow}", 'JUMLAH');

            if (! $cycles->isEmpty()) {
                $sheet->setCellValue("B{$totalRow}", "=SUM(B{$firstRow}:B{$lastRow})");
                $sheet->setCellValue("C{$totalRow}", "=SUM(C{$firstRow}:C{$lastRow})");
                $sheet->setCellValue("D{$totalRow}", "=SUM(D{$firstRow}:D{$lastRow})");
                $sheet->setCellValue("E{$totalRow}", "=SUM(E{$firstRow}:E{$lastRow})");
                $sheet->setCellValue("F{$totalRow}", "=SUM(F{$firstRow}:F{$lastRow})");
            } else {
                $sheet->setCellValue("B{$totalRow}", 0);
                $sheet->setCellValue("C{$totalRow}", 0);
                $sheet->setCellValue("D{$totalRow}", 0);
                $sheet->setCellValue("E{$totalRow}", 0);
                $sheet->setCellValue("F{$totalRow}", 0);
            }
            $sheet->setCellValue("G{$totalRow}", "=IFERROR(D{$totalRow}/B{$totalRow},0)");

            $range = "A{$totalRow}:G{$totalRow}";
            $sheet->getStyle($range)->getFont()->setName('Arial')->setSize(11)->setBold(true);
            $sheet->getStyle($range)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->getStyle("B{$totalRow}:F{$totalRow}")->getNumberFormat()->setFormatCode(self::RECAP_NUMBER_FORMAT);
            $sheet->getStyle("B{$totalRow}:F{$totalRow}")->getNumberFormat()->setFormatCode(self::RECAP_NUMBER_FORMAT);
            $sheet->getStyle("G{$totalRow}")->getNumberFormat()->setFormatCode(self::SUMMARY_FCR_FORMAT);
        }

        // --- Borders: hair grid, thin rules above header and above total, medium outline ---
        $lastStyleRow = $hasTotal ? $totalRow : $lastRow;

        for ($rowNo = $headerRow; $rowNo <= $lastStyleRow; $rowNo++) {
            for ($column = 1; $column <= 7; $column++) {
                $borders = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$rowNo)
                    ->getStyle()
                    ->getBorders();

                $borders->getTop()->applyFromArray($hair);
                $borders->getBottom()->applyFromArray($hair);
                $borders->getLeft()->applyFromArray($hair);
                $borders->getRight()->applyFromArray($hair);
            }
        }

        // Thin horizontal rules between header / body and between body / total (template style).
        for ($column = 1; $column <= 7; $column++) {
            $sheet->getCell(Coordinate::stringFromColumnIndex($column).$headerRow)
                ->getStyle()->getBorders()->getTop()->applyFromArray($thin);
            $sheet->getCell(Coordinate::stringFromColumnIndex($column).$headerRow)
                ->getStyle()->getBorders()->getBottom()->applyFromArray($thin);
        }

        if ($hasTotal) {
            for ($column = 1; $column <= 7; $column++) {
                $sheet->getCell(Coordinate::stringFromColumnIndex($column).$totalRow)
                    ->getStyle()->getBorders()->getTop()->applyFromArray($thin);
                $sheet->getCell(Coordinate::stringFromColumnIndex($column).$totalRow)
                    ->getStyle()->getBorders()->getBottom()->applyFromArray($thin);
            }
        }

        // Medium outline around the whole table.
        for ($column = 1; $column <= 7; $column++) {
            $sheet->getCell(Coordinate::stringFromColumnIndex($column).$headerRow)
                ->getStyle()->getBorders()->getTop()->applyFromArray($medium);
            $sheet->getCell(Coordinate::stringFromColumnIndex($column).$lastStyleRow)
                ->getStyle()->getBorders()->getBottom()->applyFromArray($medium);
        }
        for ($rowNo = $headerRow; $rowNo <= $lastStyleRow; $rowNo++) {
            $sheet->getCell("A{$rowNo}")->getStyle()->getBorders()->getLeft()->applyFromArray($medium);
            $sheet->getCell("G{$rowNo}")->getStyle()->getBorders()->getRight()->applyFromArray($medium);
        }

        // --- Page setup ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:G'.($lastStyleRow + 2))
            ->setHorizontalCentered(true);

        $sheet->getPageMargins()
            ->setLeft(0.3)
            ->setRight(0.3)
            ->setTop(0.4)
            ->setBottom(0.4)
            ->setHeader(0.2)
            ->setFooter(0.2);

        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
    }

    /**
     * Draw one expense table (spacers, title, pool info, header, rows, divider,
     * total, place/date and name).
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     * @param  int  $offset  rows to shift the fixed layout constants down
     * @return int  row number of the name row (last row used by this table)
     */
    private function buildExpenseTable(
        Worksheet $sheet,
        string $cycleLabel,
        ?Carbon $seedDate,
        Collection $expenses,
        string $userName,
        int $offset,
    ): int {
        $hair = ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'FF000000']];
        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF000000']];

        $lastColumn = self::LAST_COLUMN;
        $amountFirstColumn = self::AMOUNT_FIRST_COLUMN;

        // --- Styling helpers ---

        /**
        * Border every cell of a table row, including the cells that live inside a
        * merged range. Excel draws the internal grid lines from those cells, so
        * styling only the anchor cell of a merge leaves gaps in the grid.
        * Column A is closed with a thin line on its left, the "Jumlah" block with a
        * thin line on its right; every other edge stays hair thin.
        */
        $borderTableRow = function (int $rowNo, bool $outlined = false) use ($sheet, $hair, $thin, $lastColumn, $amountFirstColumn) {
            for ($column = 1; $column <= $lastColumn; $column++) {
                $borders = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$rowNo)
                    ->getStyle()
                    ->getBorders();

                $borders->getTop()->applyFromArray($outlined ? $thin : $hair);
                $borders->getBottom()->applyFromArray($outlined ? $thin : $hair);
                $borders->getLeft()->applyFromArray($column === 1 ? $thin : $hair);
                $borders->getRight()->applyFromArray($column >= $amountFirstColumn ? $thin : $hair);
            }
        };

        /**
        * Apply an alignment (and optionally a number format) to a whole range.
        */
        $alignRange = function (string $range, string $horizontal, string $vertical, bool $wrap = false, ?string $format = null) use ($sheet) {
            $alignment = $sheet->getStyle($range)->getAlignment();

            $alignment->setHorizontal($horizontal)->setVertical($vertical)->setWrapText($wrap);

            if ($format !== null) {
                $sheet->getStyle($range)->getNumberFormat()->setFormatCode($format);
            }
        };

        /**
        * Give a whole range the report font: Arial 11, optionally bold.
        */
        $fontRange = function (string $range, bool $bold = false) use ($sheet) {
            $sheet->getStyle($range)->getFont()->setName('Arial')->setSize(11)->setBold($bold);
        };

        // --- Empty spacer rows above the title ---
        for ($rowNo = 1 + $offset; $rowNo <= self::SPACER_ROWS + $offset; $rowNo++) {
            $sheet->getRowDimension($rowNo)->setRowHeight(self::SPACER_ROW_HEIGHT);
        }

        // --- Title ---
        $titleRow = self::TITLE_ROW + $offset;
        $titleRange = "A{$titleRow}:X{$titleRow}";

        $sheet->getRowDimension($titleRow)->setRowHeight(self::TITLE_ROW_HEIGHT);
        $sheet->mergeCells($titleRange);
        $sheet->setCellValue("A{$titleRow}", 'BIAYA DAN PENGGUNAAN PAKAN KOLAM IKAN');

        $sheet->getStyle($titleRange)->getFont()->setName('Arial')->setSize(14)->setBold(true);
        $sheet->getStyle($titleRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // --- Pool info ---
        $poolRow = 9 + $offset;
        $seedRow = 10 + $offset;

        $sheet->setCellValue("A{$poolRow}", 'NAMA KOLAM');
        $sheet->setCellValue("F{$poolRow}", ":  {$cycleLabel}");
        $sheet->setCellValue("A{$seedRow}", 'TGL. MASUK BIBIT');
        $sheet->setCellValue("F{$seedRow}", ':  '.($seedDate ? $this->formatDateIDN($seedDate) : '-'));

        $fontRange("A{$poolRow}:A{$seedRow}");
        $fontRange("F{$poolRow}:F{$seedRow}");

        // --- Header row ---
        $headerRow = self::HEADER_ROW + $offset;
        $sheet->getRowDimension($headerRow)->setRowHeight(self::HEADER_ROW_HEIGHT);

        $headers = [
            ['A', 'A', 'No.'],
            ['B', 'D', 'Hari/Tanggal'],
            ['E', 'M', 'Uraian'],
            ['N', 'O', 'Volume'],
            ['P', 'Q', 'Satuan'],
            ['R', 'T', 'Harga Satuan'],
            ['U', 'X', 'Jumlah'],
        ];

        foreach ($headers as [$from, $to, $headerLabel]) {
            if ($from !== $to) {
                $sheet->mergeCells("{$from}{$headerRow}:{$to}{$headerRow}");
            }

            $sheet->setCellValue("{$from}{$headerRow}", $headerLabel);
        }

        $fontRange("A{$headerRow}:X{$headerRow}");
        $alignRange("A{$headerRow}:X{$headerRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_BOTTOM, true);
        $borderTableRow($headerRow, outlined: true);

        // Column groups of a "biaya" row: date, description, volume, unit, price, amount.
        $dataGroups = [['B', 'D'], ['E', 'M'], ['N', 'O'], ['P', 'Q'], ['R', 'T'], ['U', 'X']];

        /**
        * Merge and style one "biaya" row. The divider row of the reference workbook
        * shares the alignment of a data row but keeps the workbook default font and
        * generic number formats, hence the two flags.
        *
        * @param  array<int, array{0: string, 1: string}>  $groups
        */
        $drawExpenseRow = function (int $rowNo, array $groups, bool $withFont = true, bool $withFormats = true) use ($sheet, $alignRange, $fontRange, $borderTableRow) {
            foreach ($groups as [$from, $to]) {
                if ($from !== $to) {
                    $sheet->mergeCells("{$from}{$rowNo}:{$to}{$rowNo}");
                }
            }

            if ($withFont) {
                $fontRange("A{$rowNo}:X{$rowNo}");
            }

            $alignRange("A{$rowNo}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
            $alignRange("B{$rowNo}:D{$rowNo}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: $withFormats ? 'dd/mm/yyyy' : null);
            $alignRange("E{$rowNo}:M{$rowNo}", Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_TOP, true);
            $alignRange("N{$rowNo}:O{$rowNo}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
            $alignRange("P{$rowNo}:Q{$rowNo}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
            $alignRange("R{$rowNo}:T{$rowNo}", Alignment::HORIZONTAL_RIGHT, Alignment::VERTICAL_CENTER, format: $withFormats ? self::CURRENCY_FORMAT : null);
            $alignRange("U{$rowNo}:X{$rowNo}", Alignment::HORIZONTAL_RIGHT, Alignment::VERTICAL_CENTER, format: $withFormats ? self::CURRENCY_FORMAT : null);

            $borderTableRow($rowNo);
        };

        // --- Expense rows ---
        $startRow = self::FIRST_DATA_ROW + $offset;
        $rowNo = $startRow;

        foreach ($expenses as $index => $expense) {
            $drawExpenseRow($rowNo, $dataGroups);

            $sheet->setCellValue("A{$rowNo}", $index + 1);
            // The date has to go in as an Excel serial, otherwise the cell is written
            // as text and the dd/mm/yyyy number format below has nothing to format.
            $sheet->setCellValue("B{$rowNo}", $expense->expense_date ? Date::PHPToExcel($expense->expense_date) : null);
            $sheet->setCellValue("E{$rowNo}", $expense->description);
            $sheet->setCellValue("N{$rowNo}", (float) $expense->volume);
            $sheet->setCellValue("P{$rowNo}", $expense->unit);
            $sheet->setCellValue("R{$rowNo}", (float) $expense->unit_price);
            $sheet->setCellValue("U{$rowNo}", "=N{$rowNo}*R{$rowNo}");

            // A wrapped "Uraian" needs a second line of room.
            $description = (string) $expense->description;
            $lineCount = max(1, (int) ceil(mb_strlen($description) / self::DESCRIPTION_CHARS_PER_LINE));
            $sheet->getRowDimension($rowNo)->setRowHeight(max(self::DATA_ROW_HEIGHT, $lineCount * self::DATA_ROW_HEIGHT));

            $rowNo++;
        }

        // --- Divider row ---
        $drawExpenseRow($rowNo, $dataGroups, withFont: false, withFormats: false);
        $sheet->setCellValue("U{$rowNo}", '-');
        $rowNo++;

        // --- Total row ---
        $totalRow = $rowNo;
        $totalGroups = [['B', 'M'], ['N', 'O'], ['P', 'Q'], ['R', 'T'], ['U', 'X']];

        foreach ($totalGroups as [$from, $to]) {
            $sheet->mergeCells("{$from}{$totalRow}:{$to}{$totalRow}");
        }

        // The amount of every expense row is summed into the "Jumlah" block; the
        // other total cells stay empty but keep the table borders.
        $lastDataRow = $totalRow - 1;
        $sheet->setCellValue("B{$totalRow}", 'JUMLAH');
        $sheet->setCellValue("U{$totalRow}", "=SUM(U{$startRow}:X{$lastDataRow})");

        $fontRange("B{$totalRow}:M{$totalRow}", true);
        $fontRange("U{$totalRow}:X{$totalRow}", true);

        $alignRange("B{$totalRow}:M{$totalRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_BOTTOM);
        $alignRange("U{$totalRow}:X{$totalRow}", Alignment::HORIZONTAL_RIGHT, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);

        $borderTableRow($totalRow);

        // --- Place and Date row ---
        $rowNo += 2;
        $sheet->setCellValue("P{$rowNo}", 'Koto Mesjid, '.$this->formatDateIDN(now()));

        // --- Name row ---
        $rowNo += 4;
        $sheet->setCellValue("P{$rowNo}", $userName);

        return $rowNo;
    }

    /**
     * Draw one harvest table (title, two-row header, data rows, total row).
     *
     * @param Collection $rows   rows with keys: date, name, scale_count, extra_kg
     * @param int        $offset rows to shift the fixed layout constants down
     * @return int               row number of the table's total row (last row used)
     */
    private function buildHarvestTable(Worksheet $sheet, string $label, Collection $rows, int $offset): int
    {
        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF000000']];
        $none = ['borderStyle' => Border::BORDER_NONE];

        /**
         * Border a full table row. Merged cells need their inner edges set too, but the
         * D:E and F:G "value + unit" pairs keep no vertical line between them.
         */
        $borderTableRow = function (int $rowNo) use ($sheet, $thin, $none) {
            foreach (range(1, self::HARVEST_LAST_COLUMN) as $column) {
                $borders = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$rowNo)
                    ->getStyle()
                    ->getBorders();

                $borders->getTop()->applyFromArray($thin);
                $borders->getBottom()->applyFromArray($thin);
                $borders->getLeft()->applyFromArray(in_array($column, [5, 7], true) ? $none : $thin);
                $borders->getRight()->applyFromArray(in_array($column, [4, 6], true) ? $none : $thin);
            }
        };

        // --- Title ---
        $titleRow = self::HARVEST_TITLE_ROW + $offset;
        $sheet->getRowDimension($titleRow)->setRowHeight(self::HARVEST_TITLE_ROW_HEIGHT);
        $sheet->mergeCells("A{$titleRow}:H{$titleRow}");
        $sheet->setCellValue("A{$titleRow}", "RINCIAN PANEN KOLAM {$label}");

        $sheet->getStyle("A{$titleRow}:H{$titleRow}")->getFont()
            ->setName('Calibri')->setSize(14)->setBold(true);
        $sheet->getStyle("A{$titleRow}:H{$titleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // --- Two-row header ---
        $firstHeaderRow = self::HARVEST_HEADER_ROW + $offset;
        $secondHeaderRow = $firstHeaderRow + 1;

        $sheet->getRowDimension($firstHeaderRow)->setRowHeight(self::HARVEST_HEADER_FIRST_ROW_HEIGHT);
        $sheet->getRowDimension($secondHeaderRow)->setRowHeight(self::HARVEST_HEADER_SECOND_ROW_HEIGHT);

        foreach (['A', 'B', 'C', 'H'] as $column) {
            $sheet->mergeCells("{$column}{$firstHeaderRow}:{$column}{$secondHeaderRow}");
        }

        $sheet->mergeCells("D{$firstHeaderRow}:G{$firstHeaderRow}");
        $sheet->mergeCells("D{$secondHeaderRow}:E{$secondHeaderRow}");
        $sheet->mergeCells("F{$secondHeaderRow}:G{$secondHeaderRow}");

        $sheet->setCellValue("A{$firstHeaderRow}", 'NO.');
        $sheet->setCellValue("B{$firstHeaderRow}", 'HARI/TGL.');
        $sheet->setCellValue("C{$firstHeaderRow}", 'PEMBELI');
        $sheet->setCellValue("D{$firstHeaderRow}", 'JUMLAH');
        $sheet->setCellValue("H{$firstHeaderRow}", 'TOTAL KG');
        $sheet->setCellValue("D{$secondHeaderRow}", 'Jumlah Timbang');
        $sheet->setCellValue("F{$secondHeaderRow}", 'Jumlah Kg');

        foreach ([$firstHeaderRow, $secondHeaderRow] as $headerRowNo) {
            $style = $sheet->getStyle("A{$headerRowNo}:H{$headerRowNo}");
            $style->getFont()->setName('Calibri')->setSize(11);
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

            // Range border application is unreliable across merged cells; set them
            // cell by cell so every edge of every header cell is thin.
            for ($column = 1; $column <= self::HARVEST_LAST_COLUMN; $column++) {
                $borders = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$headerRowNo)
                    ->getStyle()
                    ->getBorders();

                $borders->getTop()->applyFromArray($thin);
                $borders->getBottom()->applyFromArray($thin);
                $borders->getLeft()->applyFromArray($thin);
                $borders->getRight()->applyFromArray($thin);
            }
        }

        // --- Data rows ---
        $startRow = self::HARVEST_FIRST_DATA_ROW + $offset;
        $rowNo = $startRow;

        foreach ($rows as $index => $row) {
            $sheet->getRowDimension($rowNo)->setRowHeight(self::HARVEST_DATA_ROW_HEIGHT);

            $sheet->setCellValue("A{$rowNo}", $index + 1);
            $sheet->setCellValue("B{$rowNo}", $row['date'] ? $this->formatDateWithDayIDN($row['date']) : '-');
            $sheet->setCellValue("C{$rowNo}", $row['name']);
            $sheet->setCellValue("D{$rowNo}", $row['scale_count']);
            $sheet->setCellValue("E{$rowNo}", 'Timbang');
            $sheet->setCellValue("F{$rowNo}", $row['extra_kg']);
            $sheet->setCellValue("G{$rowNo}", 'Kg');
            $sheet->setCellValue("H{$rowNo}", "=(D{$rowNo}*".self::HARVEST_KG_PER_TIMBANG.")+F{$rowNo}");

            $style = $sheet->getStyle("A{$rowNo}:G{$rowNo}");
            $style->getFont()->setName('Calibri')->setSize(12);
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$rowNo}:B{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $style = $sheet->getStyle("H{$rowNo}");
            $style->getFont()->setName('Calibri')->setSize(12);
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_BOTTOM);

            $borderTableRow($rowNo);

            $rowNo++;
        }

        // --- Total row ---
        $lastDataRow = $rowNo - 1;
        $hasRows = $lastDataRow >= $startRow; // guard: SUM over an inverted range if the cycle has no items
        $sheet->getRowDimension($rowNo)->setRowHeight(self::HARVEST_DATA_ROW_HEIGHT);

        $sheet->mergeCells("B{$rowNo}:C{$rowNo}");
        $sheet->setCellValue("B{$rowNo}", 'JUMLAH KOLAM');
        $sheet->setCellValue("D{$rowNo}", $hasRows ? "=SUM(D{$startRow}:D{$lastDataRow})" : 0);
        $sheet->setCellValue("E{$rowNo}", 'Timbang');
        $sheet->setCellValue("F{$rowNo}", $hasRows ? "=SUM(F{$startRow}:F{$lastDataRow})" : 0);
        $sheet->setCellValue("G{$rowNo}", 'Kg');
        $sheet->setCellValue("H{$rowNo}", $hasRows ? "=SUM(H{$startRow}:H{$lastDataRow})" : 0);

        $style = $sheet->getStyle("A{$rowNo}:H{$rowNo}");
        $style->getFont()->setName('Calibri')->setSize(12)->setBold(true);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("E{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("G{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("H{$rowNo}")->getNumberFormat()->setFormatCode(self::KG_FORMAT);

        $borderTableRow($rowNo);

        return $rowNo;
    }

    /**
     * Draw one recap table (spacer, title, two-row header, body, total row).
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     * @param  Collection<int, FisheryHarvest>  $harvests
     * @param  int  $number  running number shown in the NO. column
     * @param  int  $offset  rows to shift the fixed layout constants down
     * @return int  row number of the total row (last row used by this table)
     */
    private function buildRecapTable(
        Worksheet $sheet,
        FisheryPoolCycle $cycle,
        Collection $expenses,
        Collection $harvests,
        int $number,
        string $periodLabel,
        int $offset,
    ): int {
        $hair = ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'FF000000']];
        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF000000']];
        $medium = ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FF000000']];

        $firstColumn = self::RECAP_FIRST_COLUMN;
        $lastColumn = self::RECAP_LAST_COLUMN;

        // Column blocks: [first column index, last column index]
        $blocks = [
            'info' => [1, 3],      // A:C
            'biaya' => [4, 16],    // D:P
            'panen' => [17, 27],   // Q:AA
            'profit' => [28, 30],  // AB:AD
            'fcr' => [31, 33],     // AE:AG
        ];

        // --- Styling helpers (cell by cell: range borders are unreliable across merges) ---
        $setEdge = function (int $row, int $column, string $side, array $style) use ($sheet) {
            $sheet->getCell(Coordinate::stringFromColumnIndex($column).$row)
                ->getStyle()
                ->getBorders()
                ->{'get'.$side}()
                ->applyFromArray($style);
        };

        $grid = function (int $r1, int $r2, int $c1, int $c2, array $style) use ($setEdge) {
            for ($row = $r1; $row <= $r2; $row++) {
                for ($column = $c1; $column <= $c2; $column++) {
                    foreach (['Top', 'Bottom', 'Left', 'Right'] as $side) {
                        $setEdge($row, $column, $side, $style);
                    }
                }
            }
        };

        $outline = function (int $r1, int $r2, int $c1, int $c2, array $style) use ($setEdge) {
            for ($column = $c1; $column <= $c2; $column++) {
                $setEdge($r1, $column, 'Top', $style);
                $setEdge($r2, $column, 'Bottom', $style);
            }

            for ($row = $r1; $row <= $r2; $row++) {
                $setEdge($row, $c1, 'Left', $style);
                $setEdge($row, $c2, 'Right', $style);
            }
        };

        // Horizontal line above $row, across columns $c1..$c2.
        $hline = function (int $row, int $c1, int $c2, array $style) use ($setEdge) {
            for ($column = $c1; $column <= $c2; $column++) {
                $setEdge($row, $column, 'Top', $style);
                $setEdge($row - 1, $column, 'Bottom', $style);
            }
        };

        $align = function (string $range, string $horizontal, string $vertical = Alignment::VERTICAL_CENTER, bool $wrap = false, ?string $format = null) use ($sheet) {
            $sheet->getStyle($range)->getAlignment()
                ->setHorizontal($horizontal)->setVertical($vertical)->setWrapText($wrap);

            if ($format !== null) {
                $sheet->getStyle($range)->getNumberFormat()->setFormatCode($format);
            }
        };

        // --- Row numbers ---
        $spacerRow = 1 + $offset;
        $titleRow = self::RECAP_TITLE_ROW + $offset;
        $headerRow = self::RECAP_HEADER_ROW + $offset;
        $headerRow2 = $headerRow + 1;
        $firstRow = self::RECAP_FIRST_DATA_ROW + $offset;

        $bodyRows = max($expenses->count(), $harvests->count(), self::RECAP_MIN_BODY_ROWS);
        $lastDataRow = $firstRow + $bodyRows - 1;
        $totalRow = $lastDataRow + 1;

        // --- Spacer + title ---
        $sheet->getRowDimension($spacerRow)->setRowHeight(self::RECAP_SPACER_ROW_HEIGHT);

        foreach ([$titleRow, $titleRow + 1] as $row) {
            $sheet->getRowDimension($row)->setRowHeight(self::RECAP_TITLE_ROW_HEIGHT);
            $sheet->mergeCells("A{$row}:AG{$row}");
        }

        $sheet->setCellValue("A{$titleRow}", 'REKAPITULASI USAHA KOLAM IKAN PATIN PEMBESARAN');
        $sheet->setCellValue('A'.($titleRow + 1), $periodLabel);

        $sheet->getStyle("A{$titleRow}:AG".($titleRow + 1))->getFont()->setName('Arial')->setSize(12)->setBold(true);
        $align("A{$titleRow}:AG".($titleRow + 1), Alignment::HORIZONTAL_CENTER);

        // --- Font for the whole table ---
        $sheet->getStyle("A{$headerRow}:AG{$totalRow}")->getFont()->setName('Arial')->setSize(11);

        // --- Header ---
        $sheet->getRowDimension($headerRow)->setRowHeight(self::RECAP_HEADER_FIRST_ROW_HEIGHT);
        $sheet->getRowDimension($headerRow2)->setRowHeight(self::RECAP_HEADER_SECOND_ROW_HEIGHT);

        foreach (['A', 'B', 'C'] as $column) {
            $sheet->mergeCells("{$column}{$headerRow}:{$column}{$headerRow2}");
        }

        $sheet->mergeCells("D{$headerRow}:P{$headerRow}");
        $sheet->mergeCells("D{$headerRow2}:J{$headerRow2}");
        $sheet->mergeCells("M{$headerRow2}:P{$headerRow2}");
        $sheet->mergeCells("Q{$headerRow}:AA{$headerRow}");
        $sheet->mergeCells("Q{$headerRow2}:U{$headerRow2}");
        $sheet->mergeCells("X{$headerRow2}:AA{$headerRow2}");
        $sheet->mergeCells("AB{$headerRow}:AD{$headerRow2}");
        $sheet->mergeCells("AE{$headerRow}:AG{$headerRow2}");

        $sheet->setCellValue("A{$headerRow}", 'NO.');
        $sheet->setCellValue("B{$headerRow}", 'KOLAM');
        $sheet->setCellValue("C{$headerRow}", 'SUMBER BIBIT');
        $sheet->setCellValue("D{$headerRow}", 'BIAYA');
        $sheet->setCellValue("D{$headerRow2}", 'Uraian');
        $sheet->setCellValue("K{$headerRow2}", 'Volume');
        $sheet->setCellValue("L{$headerRow2}", 'Harga');
        $sheet->setCellValue("M{$headerRow2}", 'Jumlah');
        $sheet->setCellValue("Q{$headerRow}", 'PANEN (Kg)');
        $sheet->setCellValue("Q{$headerRow2}", 'Uraian');
        $sheet->setCellValue("V{$headerRow2}", 'Volume');
        $sheet->setCellValue("W{$headerRow2}", 'Harga');
        $sheet->setCellValue("X{$headerRow2}", 'Jumlah');
        $sheet->setCellValue("AB{$headerRow}", 'KEUNTUNGAN (Rp)');
        $sheet->setCellValue("AE{$headerRow}", 'FCR (%)');

        $align("A{$headerRow}:AG{$headerRow2}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);

        // --- Body rows ---
        $seedDate = $cycle->seed_date;

        for ($index = 0; $index < $bodyRows; $index++) {
            $row = $firstRow + $index;

            foreach (["D{$row}:J{$row}", "M{$row}:P{$row}", "Q{$row}:U{$row}", "X{$row}:AA{$row}"] as $range) {
                $sheet->mergeCells($range);
            }

            $lines = 1;

            // Left: expense
            if ($expense = $expenses->get($index)) {
                $description = trim((string) $expense->description);
                $unit = trim((string) $expense->unit);

                if ($unit !== '' && ! str_ends_with($description, ')')) {
                    $description .= " ({$unit})";
                }

                $sheet->setCellValue("D{$row}", $description);
                $sheet->setCellValue("K{$row}", (float) $expense->volume);
                $sheet->getStyle("K{$row}")->getNumberFormat()
                    ->setFormatCode($this->recapQuantityFormat((float) $expense->volume));
                $sheet->setCellValue("L{$row}", (float) $expense->unit_price);
                $sheet->setCellValue("M{$row}", "=K{$row}*L{$row}");

                $lines = max($lines, (int) ceil(mb_strlen($description) / self::RECAP_EXPENSE_CHARS_PER_LINE));
            }

            // Right: harvest (volume in Kg = timbang x scale + extra kg of its items)
            if ($harvest = $harvests->get($index)) {
                $kgPerScale = (float) ($harvest->scale ?: self::HARVEST_KG_PER_TIMBANG);
                $volume = (float) $harvest->harvestItems->sum(
                    fn ($item) => ((float) $item->scale_count * $kgPerScale) + (float) $item->extra_kg
                );
                $label = trim((string) $harvest->label);

                $sheet->setCellValue("Q{$row}", $label);
                $sheet->setCellValue("V{$row}", $volume);
                $sheet->setCellValue("W{$row}", (float) $harvest->price);
                $sheet->setCellValue("X{$row}", "=V{$row}*W{$row}");

                $lines = max($lines, (int) ceil(mb_strlen($label) / self::RECAP_HARVEST_CHARS_PER_LINE));
            }

            $sheet->getRowDimension($row)->setRowHeight(max(self::RECAP_DATA_ROW_HEIGHT, $lines * self::RECAP_DATA_ROW_HEIGHT));
        }

        $align("D{$firstRow}:J{$lastDataRow}", Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_CENTER, true);
        $align("K{$firstRow}:K{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, null);
        $align("L{$firstRow}:P{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
        $align("Q{$firstRow}:U{$lastDataRow}", Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_CENTER, true);
        $align("V{$firstRow}:AA{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);

        // NO. / KOLAM / SUMBER BIBIT: written once, spanning the whole body
        foreach (['A', 'B', 'C'] as $column) {
            $sheet->mergeCells("{$column}{$firstRow}:{$column}{$lastDataRow}");
        }

        $sheet->setCellValue("A{$firstRow}", $number);
        $sheet->setCellValue("B{$firstRow}", (string) $cycle->label);
        $sheet->setCellValue("C{$firstRow}", $seedDate ? $this->formatDateIDN($seedDate) : '-');

        $align("A{$firstRow}:C{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);
        $sheet->getStyle("A{$firstRow}:B{$firstRow}")->getFont()->setBold(true);

        // --- Keuntungan / FCR summary (top of the body, as in the template) ---
        $feedKg = $this->recapFeedKg($expenses);

        $summary = [
            // [label column, colon column, value column, first row, last row, label, value]
            ['AB', 'AC', 'AD', $firstRow, $firstRow + 2, 'Jumlah Panen', "=X{$totalRow}"],
            ['AB', 'AC', 'AD', $firstRow + 3, $firstRow + 4, 'Jumlah Biaya', "=M{$totalRow}"],
            ['AE', 'AF', 'AG', $firstRow, $firstRow + 2, 'Jumlah Pelet (Kg)', $feedKg],
            ['AE', 'AF', 'AG', $firstRow + 3, $firstRow + 4, 'Jumlah Panen (Kg)', "=V{$totalRow}"],
        ];

        foreach ($summary as [$labelColumn, $colonColumn, $valueColumn, $from, $to, $label, $value]) {
            foreach ([$labelColumn, $colonColumn, $valueColumn] as $column) {
                $sheet->mergeCells("{$column}{$from}:{$column}{$to}");
            }

            $sheet->setCellValue("{$labelColumn}{$from}", $label);
            $sheet->setCellValue("{$colonColumn}{$from}", ':');
            $sheet->setCellValue("{$valueColumn}{$from}", $value);

            $align("{$labelColumn}{$from}:{$labelColumn}{$to}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);
            $align("{$colonColumn}{$from}:{$colonColumn}{$to}", Alignment::HORIZONTAL_CENTER);
            $align("{$valueColumn}{$from}:{$valueColumn}{$to}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
        }

        // --- Total row ---
        $sheet->getRowDimension($totalRow)->setRowHeight(self::RECAP_TOTAL_ROW_HEIGHT);

        foreach (["D{$totalRow}:J{$totalRow}", "M{$totalRow}:P{$totalRow}", "Q{$totalRow}:U{$totalRow}", "X{$totalRow}:AA{$totalRow}", "AB{$totalRow}:AD{$totalRow}", "AE{$totalRow}:AG{$totalRow}"] as $range) {
            $sheet->mergeCells($range);
        }

        $sheet->setCellValue("D{$totalRow}", 'JUMLAH');
        $sheet->setCellValue("M{$totalRow}", "=SUM(M{$firstRow}:M{$lastDataRow})");
        $sheet->setCellValue("Q{$totalRow}", 'JUMLAH');
        $sheet->setCellValue("V{$totalRow}", "=SUM(V{$firstRow}:V{$lastDataRow})");
        $sheet->setCellValue("X{$totalRow}", "=SUM(X{$firstRow}:X{$lastDataRow})");
        // Keuntungan = jumlah panen - jumlah biaya; FCR as in the template = panen Kg / pelet Kg.
        $sheet->setCellValue("AB{$totalRow}", '=AD'.$firstRow.'-AD'.($firstRow + 3));
        $sheet->setCellValue("AE{$totalRow}", "=IF(AG{$firstRow}>0,AG".($firstRow + 3)."/AG{$firstRow},0)");

        $sheet->getStyle("A{$totalRow}:AG{$totalRow}")->getFont()->setBold(true);
        $align("A{$totalRow}:AG{$totalRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
        $align("D{$totalRow}:J{$totalRow}", Alignment::HORIZONTAL_CENTER);
        $align("Q{$totalRow}:U{$totalRow}", Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("AE{$totalRow}:AG{$totalRow}")->getNumberFormat()->setFormatCode('0.00');

        // --- Borders: hair grid in the three table blocks, thin rules, medium outline per block ---
        foreach (['info', 'biaya', 'panen'] as $name) {
            [$c1, $c2] = $blocks[$name];

            $grid($headerRow, $totalRow, $c1, $c2, $hair);
        }

        $hline($firstRow, $firstColumn, $lastColumn, $thin);
        $hline($totalRow, $firstColumn, $lastColumn, $thin);

        foreach ($blocks as [$c1, $c2]) {
            $outline($headerRow, $totalRow, $c1, $c2, $medium);
        }

        return $totalRow;
    }

    /**
     * Aggregate numbers of one cycle for the summary sheet.
     *
     * @return array{
     *     feed_kg: float,
     *     expense: float,
     *     harvest_kg: float,
     *     harvest_value: float,
     *     profit: float,
     *     fcr: float,
     * }
     */
    private function summaryCycleTotals(FisheryPoolCycle $cycle): array
    {
        $feedKg = $this->profitFeedKg($cycle->expenses);

        $expense = (float) $cycle->expenses->sum(
            fn (FisheryExpense $expense): float => (float) $expense->volume * (float) $expense->unit_price
        );

        $harvestKg = 0.0;
        $harvestValue = 0.0;

        foreach ($cycle->harvests as $harvest) {
            $kgPerScale = (float) ($harvest->scale ?: self::HARVEST_KG_PER_TIMBANG);

            $kg = (float) $harvest->harvestItems->sum(
                fn (FisheryHarvestItem $item): float => ((float) $item->scale_count * $kgPerScale) + (float) $item->extra_kg
            );

            $harvestKg += $kg;
            $harvestValue += $kg * (float) $harvest->price;
        }

        return [
            'feed_kg'       => $feedKg,
            'expense'       => $expense,
            'harvest_kg'    => $harvestKg,
            'harvest_value' => $harvestValue,
            'profit'        => $harvestValue - $expense,
            'fcr'           => $feedKg > 0 ? $harvestKg / $feedKg : 0.0,
        ];
    }
    

    /**
     * Format a date as an Indonesian long date, e.g. "12 September 2026".
     */
    private function formatDateIDN(Carbon $date): string
    {
        return $date->day.' '.self::MONTH_NAMES_IDN[$date->month].' '.$date->year;
    }

    /**
     * Format a date as an Indonesian month and year, e.g. "NOVEMBER 2025".
     */
    private function formatMonthIDN(Carbon $date): string
    {
        return mb_strtoupper(self::MONTH_NAMES_IDN[$date->month].' '.$date->year);
    }

    /**
     * Format a date as an Indonesian day + short date, e.g. "Rabu, 02/09/2026".
     */
    private function formatDateWithDayIDN(Carbon $date): string
    {
        $days = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];

        return $days[$date->dayOfWeek].', '.$date->format('d/m/Y');
    }

    private function simplifyFloat($number)
    {
        return (floor($number) == $number) ? (int) $number : $number;
    }
}
