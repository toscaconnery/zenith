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

    /** Row holding the title of the profit report ("REKAP OK"). */
    private const PROFIT_TITLE_ROW = 2;

    /** Row holding the "PERIODE PEMELIHARAAN ..." line. */
    private const PROFIT_PERIOD_ROW = 3;

    /** First row of the two-row profit header (rows 6 and 7). */
    private const PROFIT_HEADER_ROW = 6;

    /** First row holding profit data. */
    private const PROFIT_FIRST_DATA_ROW = 8;

    /** First column of the profit table ("A"). */
    private const PROFIT_FIRST_COLUMN = 1;

    /** Last column of the profit table ("AG"). */
    private const PROFIT_LAST_COLUMN = 33;

    /** First column of the "BIAYA"/"PANEN" data grid ("D"). */
    private const PROFIT_GRID_FIRST_COLUMN = 4;

    /** Last column of the "BIAYA"/"PANEN" data grid ("AA"). */
    private const PROFIT_GRID_LAST_COLUMN = 27;

    /** Description ("Uraian") group of an expense row ("D:J"). */
    private const PROFIT_EXPENSE_DESCRIPTION = [4, 10];

    /** Volume column of an expense row ("K"). */
    private const PROFIT_EXPENSE_VOLUME = 11;

    /** Unit price ("Harga") column of an expense row ("L"). */
    private const PROFIT_EXPENSE_PRICE = 12;

    /** Amount ("Jumlah") group of an expense row ("M:P"). */
    private const PROFIT_EXPENSE_AMOUNT = [13, 16];

    /** Description ("Uraian") group of a harvest row ("Q:U"). */
    private const PROFIT_HARVEST_DESCRIPTION = [17, 21];

    /** Volume column of a harvest row ("V"). */
    private const PROFIT_HARVEST_VOLUME = 22;

    /** Unit price ("Harga") column of a harvest row ("W"). */
    private const PROFIT_HARVEST_PRICE = 23;

    /** Amount ("Jumlah") group of a harvest row ("X:AA"). */
    private const PROFIT_HARVEST_AMOUNT = [24, 27];

    /** "KEUNTUNGAN (Rp)" label column ("AB"). */
    private const PROFIT_PROFIT_LABEL = 28;

    /** "KEUNTUNGAN (Rp)" value column ("AD"). */
    private const PROFIT_PROFIT_VALUE = 30;

    /** "FCR (%)" label column ("AE"). */
    private const PROFIT_FCR_LABEL = 31;

    /** "FCR (%)" value column ("AG"). */
    private const PROFIT_FCR_VALUE = 33;

    /** Height of the row above the title, in points. */
    private const PROFIT_SPACER_ROW_HEIGHT = 9.75;

    /** Height of the title and the period row, in points. */
    private const PROFIT_TITLE_ROW_HEIGHT = 17.6;

    /** Height of the empty row between the period and the header, in points. */
    private const PROFIT_PERIOD_SPACER_ROW_HEIGHT = 17.55;

    /** Height of the first header row, in points. */
    private const PROFIT_HEADER_ROW_HEIGHT = 31.5;

    /** Height of the second header row, in points. */
    private const PROFIT_HEADER_SECOND_ROW_HEIGHT = 18;

    /** Height of a profit data row, in points. */
    private const PROFIT_DATA_ROW_HEIGHT = 15.95;

    /** Height of the "JUMLAH" row, in points. */
    private const PROFIT_TOTAL_ROW_HEIGHT = 21.95;

    /** Height of the first row below the "JUMLAH" row, in points. */
    private const PROFIT_FOOTER_ROW_HEIGHT = 18;

    /** Height of the closing row of the profit table, in points. */
    private const PROFIT_LAST_FOOTER_ROW_HEIGHT = 15;

    /** Default row height of the profit sheet, in points. */
    private const PROFIT_DEFAULT_ROW_HEIGHT = 15;

    /** One "timbang" of big-sized fish equals this many kilograms. */
    private const PROFIT_BIG_FISH_KG_PER_TIMBANG = 45;

    /** One "timbang" of fish transferred to another pool equals this many kilograms. */
    private const PROFIT_TRANSFER_FISH_KG_PER_TIMBANG = 45;

    /** One "timbang" of smoked (salai) fish equals this many kilograms. */
    private const PROFIT_SMOKED_FISH_KG_PER_TIMBANG = 50;

    /** Roughly how many characters fit on one line of the merged "Uraian" cell ("D:J"). */
    private const PROFIT_DESCRIPTION_CHARS_PER_LINE = 26;

    /** Volume number format of the "REKAP OK" sheet (a single decimal). */
    // private const PROFIT_VOLUME_FORMAT = '_-* #,##0.0_-;\-* #,##0.0_-;_-* "-"_-;_-@_-';
    // private const PROFIT_VOLUME_FORMAT = '#,##0.##';
    private const PROFIT_VOLUME_FORMAT = '#,##0[.]##';

    /** Percentage number format used for the FCR cell. */
    private const PROFIT_FCR_FORMAT = '0.00%';

    /**
     * Column widths of the "REKAP OK" sheet, shifted left so the report starts at A.
     *
     * @var array<string, float>
     */
    private const PROFIT_COLUMN_WIDTHS = [
        'A' => 5.7109375, 'B' => 5.140625, 'C' => 13.859375,
        'D' => 3.7109375, 'E' => 3.7109375, 'F' => 3.7109375, 'G' => 3.7109375,
        'H' => 3.7109375, 'I' => 3.7109375, 'J' => 3.7109375,
        'K' => 8.140625, 'L' => 10.2890625,
        'M' => 3.7109375, 'N' => 3.7109375, 'O' => 2.4296875, 'P' => 3.7109375,
        'Q' => 3.7109375, 'R' => 3.7109375, 'S' => 3.7109375, 'T' => 3.7109375,
        'U' => 3.7109375,
        'V' => 8, 'W' => 8.7109375,
        'X' => 3.7109375, 'Y' => 3.7109375, 'Z' => 2.5703125, 'AA' => 3.7109375,
        'AB' => 8.7109375, 'AC' => 1.5703125, 'AD' => 14,
        'AE' => 11.859375, 'AF' => 1.5703125, 'AG' => 7.5703125,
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
        'F' => 5.7, 'G' => 5.1, 'H' => 13.9,
        'I' => 3.7, 'J' => 3.7, 'K' => 3.7, 'L' => 3.7, 'M' => 3.7, 'N' => 3.7, 'O' => 3.7,
        'P' => 8.1, 'Q' => 10.3,
        'R' => 3.7, 'S' => 3.7, 'T' => 2.4, 'U' => 3.7,
        'V' => 3.7, 'W' => 3.7, 'X' => 3.7, 'Y' => 3.7, 'Z' => 3.7,
        'AA' => 8.0, 'AB' => 8.7,
        'AC' => 3.7, 'AD' => 3.7, 'AE' => 2.6, 'AF' => 3.7,
        'AG' => 8.7, 'AH' => 1.6, 'AI' => 14.0,
        'AJ' => 11.9, 'AK' => 1.6, 'AL' => 7.6,
    ];
    
    private const RECAP_FIRST_COLUMN = 6;   // F
    private const RECAP_LAST_COLUMN = 38;   // AL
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
    
        // $spreadsheet = new Spreadsheet;
        // $sheet = $spreadsheet->getActiveSheet();
        // $sheet->setTitle('REKAP DETAIL');
    
        // $this->buildRecapSheet($sheet, $cycles, $this->recapPeriodLabel($cycles));
    
        // $fileName = "Rekap {$cycle->label}.xlsx";
    
        // return response()->streamDownload(function () use ($spreadsheet) {
        //     $writer = new XlsxWriter($spreadsheet);
    
        //     $writer->save('php://output');
        // }, $fileName, [
        //     'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        // ]);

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
     * Download an XLSX profit (keuntungan) report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/excel/profit/{cycleId}
     */
    public function profitExcelReport(Request $request, int $cycleId): Response
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with('pool')
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        // The report lists all harvests and every expense of the cycle; the feed of a
        // feed expense is needed to turn a number of sacks into kilograms (FCR).
        $harvestItems = $cycle->harvestItems()
            ->orderBy('id')
            ->get();

        $expenses = $cycle->expenses()
            ->with('feed')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('REKAP KEUNTUNGAN');

        $this->buildProfitSheet($sheet, $cycle, $expenses, $harvestItems);

        $fileName = "Rekap Keuntungan {$cycle->label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Draw the "REKAP KEUNTUNGAN" worksheet, mirroring the "REKAP OK" sheet of
     * excel/test.xlsx for a single cycle: the expenses ("BIAYA") on the left, the
     * harvest ("PANEN") in the middle and the resulting profit ("KEUNTUNGAN") and
     * feed conversion ratio ("FCR") of the cycle on the right.
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     * @param  Collection<int, FisheryHarvestItem>  $harvestItems
     */
    private function buildProfitSheet(
        Worksheet $sheet,
        FisheryPoolCycle $cycle,
        Collection $expenses,
        Collection $harvestItems,
    ): void {
        $medium = ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FF000000']];
        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF000000']];
        $hair = ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'FF000000']];
        $none = ['borderStyle' => Border::BORDER_NONE];
        $borderStyles = ['none' => $none, 'hair' => $hair, 'thin' => $thin, 'medium' => $medium];

        // --- Column widths ---
        foreach (self::PROFIT_COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(self::PROFIT_DEFAULT_ROW_HEIGHT);

        /** Turn a block of the table into an A1-style range, e.g. "A8:G8". */
        $range = fn (int $fromColumn, int $fromRow, int $toColumn, int $toRow): string => Coordinate::stringFromColumnIndex($fromColumn).$fromRow.':'.Coordinate::stringFromColumnIndex($toColumn).$toRow;

        /** Apply an alignment (and optionally a number format) to a whole range. */
        $alignRange = function (string $range, string $horizontal, string $vertical, bool $wrap = false, ?string $format = null) use ($sheet) {
            $alignment = $sheet->getStyle($range)->getAlignment();

            $alignment->setHorizontal($horizontal)->setVertical($vertical)->setWrapText($wrap);

            if ($format !== null) {
                $sheet->getStyle($range)->getNumberFormat()->setFormatCode($format);
            }
        };

        /** Give a whole range the report font: Arial 11, optionally bold and/or larger. */
        $fontRange = function (string $range, bool $bold = false, float $size = 11) use ($sheet) {
            $sheet->getStyle($range)->getFont()->setName('Arial')->setSize($size)->setBold($bold);
        };

        /**
         * Paint every cell of a profit row. `$kind` selects the horizontal outline of
         * the row: the table rows only draw lines inside the "BIAYA"/"PANEN" grid,
         * while the header and footer rows frame the table as a whole. Merged cells
         * need their inner edges set too, so the outline is applied cell by cell.
         */
        $borderRow = function (int $rowNo, string $kind) use ($sheet, $borderStyles, $none) {
            for ($column = self::PROFIT_FIRST_COLUMN; $column <= self::PROFIT_LAST_COLUMN; $column++) {
                $inGrid = $column >= self::PROFIT_GRID_FIRST_COLUMN && $column <= self::PROFIT_GRID_LAST_COLUMN;

                [$left, $right] = match ($kind) {
                    // The two closing rows are single merged blocks without a grid.
                    'footer_first' => $column === self::PROFIT_FIRST_COLUMN
                        ? ['medium', null]
                        : ($column === self::PROFIT_LAST_COLUMN ? [null, 'medium'] : [null, null]),
                    'footer_last' => $column === self::PROFIT_LAST_COLUMN ? [null, 'thin'] : [null, null],
                    default => $this->profitVerticalBorders($column),
                };

                [$top, $bottom] = match ($kind) {
                    'header_first' => ['medium', 'thin'],
                    'header_second' => ['hair', 'thin'],
                    'data' => [$inGrid ? 'hair' : 'none', $inGrid ? 'hair' : 'none'],
                    // The first data row closes the header with a thin line.
                    'data_first' => ['thin', $inGrid ? 'hair' : 'none'],
                    'total' => ['hair', 'thin'],
                    'footer_first' => ['thin', 'thin'],
                    'footer_last' => ['medium', 'none'],
                    default => ['none', 'none'],
                };

                $borders = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$rowNo)
                    ->getStyle()
                    ->getBorders();

                $borders->getTop()->applyFromArray($borderStyles[$top]);
                $borders->getBottom()->applyFromArray($borderStyles[$bottom]);
                $borders->getLeft()->applyFromArray($left === null ? $none : $borderStyles[$left]);
                $borders->getRight()->applyFromArray($right === null ? $none : $borderStyles[$right]);
            }
        };

        // --- Title and period ---
        $titleRow = self::PROFIT_TITLE_ROW;
        $periodRow = self::PROFIT_PERIOD_ROW;

        $sheet->getRowDimension(1)->setRowHeight(self::PROFIT_SPACER_ROW_HEIGHT);
        $sheet->getRowDimension($titleRow)->setRowHeight(self::PROFIT_TITLE_ROW_HEIGHT);
        $sheet->getRowDimension($periodRow)->setRowHeight(self::PROFIT_TITLE_ROW_HEIGHT);
        $sheet->getRowDimension(5)->setRowHeight(self::PROFIT_PERIOD_SPACER_ROW_HEIGHT);

        $sheet->mergeCells($range(self::PROFIT_FIRST_COLUMN, $titleRow, self::PROFIT_LAST_COLUMN, $titleRow));
        $sheet->setCellValue('A'.$titleRow, 'REKAPITULASI USAHA KOLAM IKAN PATIN PEMBESARAN');

        $sheet->mergeCells($range(self::PROFIT_FIRST_COLUMN, $periodRow, self::PROFIT_LAST_COLUMN, $periodRow));
        $sheet->setCellValue('A'.$periodRow, 'PERIODE PEMELIHARAAN BULAN '.$this->profitPeriod($cycle));

        foreach ([$titleRow, $periodRow] as $rowNo) {
            $titleRange = $range(self::PROFIT_FIRST_COLUMN, $rowNo, self::PROFIT_LAST_COLUMN, $rowNo);

            $fontRange($titleRange, bold: true, size: 12);
            $alignRange($titleRange, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_BOTTOM);
        }

        // --- Two-row header ---
        $headerRow = self::PROFIT_HEADER_ROW;
        $secondHeaderRow = $headerRow + 1;

        $sheet->getRowDimension($headerRow)->setRowHeight(self::PROFIT_HEADER_ROW_HEIGHT);
        $sheet->getRowDimension($secondHeaderRow)->setRowHeight(self::PROFIT_HEADER_SECOND_ROW_HEIGHT);

        // "NO.", "KOLAM" and "SUMBER BIBIT" span both header rows.
        foreach ([self::PROFIT_FIRST_COLUMN, self::PROFIT_FIRST_COLUMN + 1, self::PROFIT_FIRST_COLUMN + 2] as $column) {
            $sheet->mergeCells($range($column, $headerRow, $column, $secondHeaderRow));
        }

        // The "BIAYA", "PANEN (Kg)", "KEUNTUNGAN (Rp)" and "FCR (%)" blocks span them too.
        $sheet->mergeCells($range(self::PROFIT_GRID_FIRST_COLUMN, $headerRow, self::PROFIT_EXPENSE_AMOUNT[1], $headerRow));
        $sheet->mergeCells($range(self::PROFIT_HARVEST_DESCRIPTION[0], $headerRow, self::PROFIT_GRID_LAST_COLUMN, $headerRow));
        $sheet->mergeCells($range(self::PROFIT_PROFIT_LABEL, $headerRow, self::PROFIT_PROFIT_VALUE, $secondHeaderRow));
        $sheet->mergeCells($range(self::PROFIT_FCR_LABEL, $headerRow, self::PROFIT_FCR_VALUE, $secondHeaderRow));

        $headerLabels = [
            self::PROFIT_FIRST_COLUMN => 'NO.',
            self::PROFIT_FIRST_COLUMN + 1 => 'KOLAM',
            self::PROFIT_FIRST_COLUMN + 2 => 'SUMBER BIBIT',
            self::PROFIT_GRID_FIRST_COLUMN => 'BIAYA',
            self::PROFIT_HARVEST_DESCRIPTION[0] => 'PANEN (Kg)',
            self::PROFIT_PROFIT_LABEL => 'KEUNTUNGAN (Rp)',
            self::PROFIT_FCR_LABEL => 'FCR (%)',
        ];

        foreach ($headerLabels as $column => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($column).$headerRow, $label);
        }

        // Second header row: the "Uraian / Volume / Harga / Jumlah" group headers.
        $subHeaderLabels = [
            self::PROFIT_EXPENSE_DESCRIPTION[0] => 'Uraian',
            self::PROFIT_EXPENSE_VOLUME => 'Volume',
            self::PROFIT_EXPENSE_PRICE => 'Harga',
            self::PROFIT_EXPENSE_AMOUNT[0] => 'Jumlah',
            self::PROFIT_HARVEST_DESCRIPTION[0] => 'Uraian',
            self::PROFIT_HARVEST_VOLUME => 'Volume',
            self::PROFIT_HARVEST_PRICE => 'Harga',
            self::PROFIT_HARVEST_AMOUNT[0] => 'Jumlah',
        ];

        foreach ($subHeaderLabels as $column => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($column).$secondHeaderRow, $label);
        }

        // "Uraian" covers the description block, "Jumlah" the money block of its table.
        foreach ([self::PROFIT_EXPENSE_DESCRIPTION, self::PROFIT_EXPENSE_AMOUNT, self::PROFIT_HARVEST_DESCRIPTION, self::PROFIT_HARVEST_AMOUNT] as [$from, $to]) {
            $sheet->mergeCells($range($from, $secondHeaderRow, $to, $secondHeaderRow));
        }

        foreach ([$headerRow, $secondHeaderRow] as $rowNo) {
            $headerRange = $range(self::PROFIT_FIRST_COLUMN, $rowNo, self::PROFIT_LAST_COLUMN, $rowNo);

            $fontRange($headerRange);
            $alignRange($headerRange, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);
        }

        $borderRow($headerRow, 'header_first');
        $borderRow($secondHeaderRow, 'header_second');

        // --- Data rows of the table ---
        $harvestRows = $this->profitHarvestRows($cycle, $harvestItems);

        // Every harvest category occupies two rows, like the reference workbook, so
        // the table is as tall as the longer of the expense and harvest block.
        $dataRowCount = max($expenses->count(), count($harvestRows) * 2);
        $firstDataRow = self::PROFIT_FIRST_DATA_ROW;
        $lastDataRow = $firstDataRow + $dataRowCount - 1;
        $totalRow = $lastDataRow + 1;

        for ($rowNo = $firstDataRow; $rowNo <= $lastDataRow; $rowNo++) {
            $sheet->getRowDimension($rowNo)->setRowHeight(self::PROFIT_DATA_ROW_HEIGHT);

            $sheet->mergeCells($range(self::PROFIT_EXPENSE_DESCRIPTION[0], $rowNo, self::PROFIT_EXPENSE_DESCRIPTION[1], $rowNo));
            $sheet->mergeCells($range(self::PROFIT_EXPENSE_AMOUNT[0], $rowNo, self::PROFIT_EXPENSE_AMOUNT[1], $rowNo));

            $borderRow($rowNo, $rowNo === $firstDataRow ? 'data_first' : 'data');
        }

        // The pool of the cycle and its seed date, like the reference lists the pool
        // under "KOLAM" and the date the seed arrived under "SUMBER BIBIT".
        $sheet->setCellValue('A'.$firstDataRow, 1);
        $sheet->setCellValue('B'.$firstDataRow, $cycle->pool?->name ?? $cycle->label);
        $sheet->setCellValue('C'.$firstDataRow, $cycle->seed_date ? $this->formatDateIDN($cycle->seed_date) : '-');

        $fontRange('A'.$firstDataRow, bold: true);
        $alignRange($range(self::PROFIT_FIRST_COLUMN, $firstDataRow, self::PROFIT_FIRST_COLUMN + 2, $firstDataRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);

        // --- Expense ("BIAYA") rows, one row per expense ---
        foreach ($expenses as $index => $expense) {
            $rowNo = $firstDataRow + $index;
            $volume = $expense->volume;

            $sheet->setCellValue('D'.$rowNo, $expense->description);
            $sheet->setCellValue('K'.$rowNo, $volume);
            // $sheet->setCellValue('K'.$rowNo, (int) $volume == $volume ? (int) $volume : $volume);
            $sheet->setCellValue('L'.$rowNo, (float) $expense->unit_price);
            $sheet->setCellValue('M'.$rowNo, "=K{$rowNo}*L{$rowNo}");

            $sheet->getStyle('K'.$rowNo)
                ->getNumberFormat()
                ->setFormatCode(
                    ((float) $volume == (int) $volume)
                        ? '#,##0'
                        : '#,##0.##'
                );

            // A wrapped description needs room, exactly like on the "BIAYA" sheet.
            $description = (string) $expense->description;
            $lineCount = max(1, (int) ceil(mb_strlen($description) / self::PROFIT_DESCRIPTION_CHARS_PER_LINE));
            $sheet->getRowDimension($rowNo)->setRowHeight(max(self::PROFIT_DATA_ROW_HEIGHT, $lineCount * self::PROFIT_DATA_ROW_HEIGHT));

            $fontRange($range(self::PROFIT_FIRST_COLUMN, $rowNo, self::PROFIT_LAST_COLUMN, $rowNo));

            $alignRange($range(self::PROFIT_EXPENSE_DESCRIPTION[0], $rowNo, self::PROFIT_EXPENSE_DESCRIPTION[1], $rowNo), Alignment::HORIZONTAL_JUSTIFY, Alignment::VERTICAL_CENTER, true);
            // $alignRange('K'.$rowNo, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::PROFIT_VOLUME_FORMAT);
            $alignRange('K'.$rowNo, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
            $alignRange('L'.$rowNo, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
            $alignRange('M'.$rowNo, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        }

        // --- Harvest ("PANEN") rows, one two-row block per category ---
        foreach ($harvestRows as $index => $harvest) {
            $rowNo = $firstDataRow + ($index * 2);
            $nextRow = $rowNo + 1;

            $sheet->mergeCells($range(self::PROFIT_HARVEST_DESCRIPTION[0], $rowNo, self::PROFIT_HARVEST_DESCRIPTION[1], $nextRow));
            $sheet->mergeCells($range(self::PROFIT_HARVEST_VOLUME, $rowNo, self::PROFIT_HARVEST_VOLUME, $nextRow));
            $sheet->mergeCells($range(self::PROFIT_HARVEST_PRICE, $rowNo, self::PROFIT_HARVEST_PRICE, $nextRow));
            $sheet->mergeCells($range(self::PROFIT_HARVEST_AMOUNT[0], $rowNo, self::PROFIT_HARVEST_AMOUNT[1], $nextRow));

            $sheet->setCellValue('Q'.$rowNo, $harvest['label']);
            $sheet->setCellValue('V'.$rowNo, $harvest['kg']);
            $sheet->setCellValue('W'.$rowNo, $harvest['price']);
            $sheet->setCellValue('X'.$rowNo, "=V{$rowNo}*W{$rowNo}");

            $fontRange($range(self::PROFIT_FIRST_COLUMN, $rowNo, self::PROFIT_LAST_COLUMN, $nextRow));

            $alignRange($range(self::PROFIT_HARVEST_DESCRIPTION[0], $rowNo, self::PROFIT_HARVEST_DESCRIPTION[1], $nextRow), Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_CENTER, true);
            $alignRange($range(self::PROFIT_HARVEST_VOLUME, $rowNo, self::PROFIT_HARVEST_VOLUME, $nextRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
            $alignRange($range(self::PROFIT_HARVEST_PRICE, $rowNo, self::PROFIT_HARVEST_PRICE, $nextRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
            $alignRange($range(self::PROFIT_HARVEST_AMOUNT[0], $rowNo, self::PROFIT_HARVEST_AMOUNT[1], $nextRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        }

        // --- "KEUNTUNGAN (Rp)" and "FCR (%)" summary of the cycle ---
        // The reference splits the summary over the first five rows of the table:
        // "Jumlah Panen"/"Jumlah Pelet (Kg)" cover rows 8-10, "Jumlah Biaya"/
        // "Jumlah Panen (Kg)" the rows 11-12 below them.
        $expenseSummaryRow = $firstDataRow + 3;
        $feedKg = $this->profitFeedKg($expenses);

        $summaryBlocks = [
            [
                'rows' => [$firstDataRow, $expenseSummaryRow - 1],
                'label' => 'Jumlah Panen',
                'value' => "=X{$totalRow}",
                'fcrLabel' => 'Jumlah Pelet (Kg)',
                'fcrValue' => $feedKg,
            ],
            [
                'rows' => [$expenseSummaryRow, $firstDataRow + 4],
                'label' => 'Jumlah Biaya',
                'value' => "=M{$totalRow}",
                'fcrLabel' => 'Jumlah Panen (Kg)',
                'fcrValue' => "=V{$totalRow}",
            ],
        ];

        foreach ($summaryBlocks as $block) {
            [$fromRow, $toRow] = $block['rows'];

            $cells = [
                self::PROFIT_PROFIT_LABEL => $block['label'],
                self::PROFIT_PROFIT_LABEL + 1 => ':',
                self::PROFIT_PROFIT_VALUE => $block['value'],
                self::PROFIT_FCR_LABEL => $block['fcrLabel'],
                self::PROFIT_FCR_LABEL + 1 => ':',
                self::PROFIT_FCR_VALUE => $block['fcrValue'],
            ];

            foreach ($cells as $column => $value) {
                $sheet->mergeCells($range($column, $fromRow, $column, $toRow));
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($column).$fromRow, $value);

                $cellRange = $range($column, $fromRow, $column, $toRow);
                $isValue = in_array($column, [self::PROFIT_PROFIT_VALUE, self::PROFIT_FCR_VALUE], true);

                $fontRange($cellRange);
                $alignRange($cellRange, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true, $isValue ? self::CURRENCY_FORMAT : null);
            }
        }

        // --- Total ("JUMLAH") row, carrying the profit and the FCR of the cycle ---
        $sheet->getRowDimension($totalRow)->setRowHeight(self::PROFIT_TOTAL_ROW_HEIGHT);

        $sheet->mergeCells($range(self::PROFIT_EXPENSE_DESCRIPTION[0], $totalRow, self::PROFIT_EXPENSE_DESCRIPTION[1], $totalRow));
        $sheet->mergeCells($range(self::PROFIT_EXPENSE_AMOUNT[0], $totalRow, self::PROFIT_EXPENSE_AMOUNT[1], $totalRow));
        $sheet->mergeCells($range(self::PROFIT_HARVEST_DESCRIPTION[0], $totalRow, self::PROFIT_HARVEST_DESCRIPTION[1], $totalRow));
        $sheet->mergeCells($range(self::PROFIT_HARVEST_AMOUNT[0], $totalRow, self::PROFIT_HARVEST_AMOUNT[1], $totalRow));
        $sheet->mergeCells($range(self::PROFIT_PROFIT_LABEL, $totalRow, self::PROFIT_PROFIT_VALUE, $totalRow));
        $sheet->mergeCells($range(self::PROFIT_FCR_LABEL, $totalRow, self::PROFIT_FCR_VALUE, $totalRow));

        $sheet->setCellValue('D'.$totalRow, 'JUMLAH');
        $sheet->setCellValue('M'.$totalRow, "=SUM(M{$firstDataRow}:M{$lastDataRow})");
        $sheet->setCellValue('Q'.$totalRow, 'JUMLAH');
        $sheet->setCellValue('V'.$totalRow, "=SUM(V{$firstDataRow}:V{$lastDataRow})");
        $sheet->setCellValue('X'.$totalRow, "=SUM(X{$firstDataRow}:X{$lastDataRow})");

        // The profit of a cycle is its harvest minus its expenses; the FCR relates the
        // harvested weight to the weight of the feed that was used.
        $sheet->setCellValue('AB'.$totalRow, "=AD{$firstDataRow}-AD{$expenseSummaryRow}");
        $sheet->setCellValue('AE'.$totalRow, "=IFERROR(AG{$expenseSummaryRow}/AG{$firstDataRow},0)");

        $fontRange($range(self::PROFIT_FIRST_COLUMN, $totalRow, self::PROFIT_LAST_COLUMN, $totalRow), bold: true);

        $alignRange('D'.$totalRow, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
        $alignRange('Q'.$totalRow, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER);
        $alignRange('M'.$totalRow, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        $alignRange('V'.$totalRow, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        $alignRange('X'.$totalRow, Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        $alignRange($range(self::PROFIT_PROFIT_LABEL, $totalRow, self::PROFIT_PROFIT_VALUE, $totalRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::CURRENCY_FORMAT);
        $alignRange($range(self::PROFIT_FCR_LABEL, $totalRow, self::PROFIT_FCR_VALUE, $totalRow), Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, format: self::PROFIT_FCR_FORMAT);

        $borderRow($totalRow, 'total');

        // --- Closing rows of the table ---
        $footerFirstRow = $totalRow + 1;
        $footerLastRow = $totalRow + 2;

        $sheet->getRowDimension($footerFirstRow)->setRowHeight(self::PROFIT_FOOTER_ROW_HEIGHT);
        $sheet->getRowDimension($footerLastRow)->setRowHeight(self::PROFIT_LAST_FOOTER_ROW_HEIGHT);

        $sheet->mergeCells($range(self::PROFIT_FIRST_COLUMN, $footerFirstRow, self::PROFIT_LAST_COLUMN, $footerFirstRow));
        $borderRow($footerFirstRow, 'footer_first');

        foreach ([self::PROFIT_EXPENSE_DESCRIPTION, self::PROFIT_EXPENSE_AMOUNT, self::PROFIT_HARVEST_DESCRIPTION, self::PROFIT_HARVEST_AMOUNT, [self::PROFIT_PROFIT_LABEL, self::PROFIT_PROFIT_VALUE], [self::PROFIT_FCR_LABEL, self::PROFIT_FCR_VALUE]] as [$from, $to]) {
            $sheet->mergeCells($range($from, $footerLastRow, $to, $footerLastRow));
        }

        $borderRow($footerLastRow, 'footer_last');

        // --- Page setup ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:AG'.$footerLastRow)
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
     * The vertical grid of a profit row cell. Medium lines frame the "BIAYA",
     * "PANEN", "KEUNTUNGAN" and "FCR" blocks, hair lines separate the cells inside
     * of them and the "SUMBER BIBIT" column stays open on its right side, like in
     * the reference workbook.
     *
     * @return array{0: string|null, 1: string|null} The kind of the left and right border.
     */
    private function profitVerticalBorders(int $column): array
    {
        /** @var array<int, array{0: string|null, 1: string|null}> $borders */
        $borders = [
            self::PROFIT_FIRST_COLUMN => ['medium', 'hair'],          // A  - "NO."
            self::PROFIT_FIRST_COLUMN + 1 => ['hair', 'hair'],        // B  - "KOLAM"
            self::PROFIT_FIRST_COLUMN + 2 => ['hair', null],          // C  - "SUMBER BIBIT"
            self::PROFIT_EXPENSE_DESCRIPTION[0] => ['medium', null],  // D  - opens "BIAYA"
            self::PROFIT_EXPENSE_AMOUNT[1] => [null, 'medium'],       // P  - closes "BIAYA"
            self::PROFIT_HARVEST_DESCRIPTION[0] => ['medium', null],  // Q  - opens "PANEN"
            self::PROFIT_HARVEST_AMOUNT[1] => [null, 'medium'],       // AA - closes "PANEN"
            self::PROFIT_PROFIT_LABEL => ['medium', null],            // AB - opens "KEUNTUNGAN (Rp)"
            self::PROFIT_PROFIT_VALUE => [null, 'medium'],            // AD - closes "KEUNTUNGAN (Rp)"
            self::PROFIT_FCR_LABEL => ['medium', null],               // AE - opens "FCR (%)"
            self::PROFIT_FCR_VALUE => [null, 'medium'],               // AG - closes "FCR (%)"
        ];

        if (isset($borders[$column])) {
            return $borders[$column];
        }

        // Inside the "BIAYA" and "PANEN" tables the cells are separated by a hair
        // line; the ":" separators and the values of the "KEUNTUNGAN"/"FCR" blocks sit
        // inside a merged range, so only their outer edges are drawn.
        return $column <= self::PROFIT_GRID_LAST_COLUMN ? ['hair', 'hair'] : [null, null];
    }

    /**
     * The harvest ("PANEN") rows of the profit report: the kilogram total and the
     * price per kilogram of every harvest category, in the order of the reference
     * workbook (big fish, fish transferred to another pool and smoked fish).
     *
     * @param  Collection<int, FisheryHarvestItem>  $harvestItems
     * @return list<array{label: string, kg: float, price: float}>
     */
    private function profitHarvestRows(FisheryPoolCycle $cycle, Collection $harvestItems): array
    {
        $categories = [
            'besar' => ['Panen Ikan Besar (Kg)', (float) ($cycle->harvest?->adult_price ?? 0), self::PROFIT_BIG_FISH_KG_PER_TIMBANG],
            'langsir' => ['Panen Langsir (Kg)', (float) ($cycle->harvest?->transfer_price ?? 0), self::PROFIT_TRANSFER_FISH_KG_PER_TIMBANG],
            'salai' => ['Panen Salai (Kg)', (float) ($cycle->harvest?->smoked_price ?? 0), self::PROFIT_SMOKED_FISH_KG_PER_TIMBANG],
        ];

        $rows = [];

        foreach ($categories as $category => [$label, $price, $kgPerTimbang]) {
            // Every "timbang" holds a fixed number of kilograms; the fish that is put
            // on the scale on top of it is counted separately.
            $kg = $harvestItems
                ->where('category', $category)
                ->sum(fn (FisheryHarvestItem $item): float => ((int) $item->scale_count * $kgPerTimbang) + (int) $item->extra_kg);

            $rows[] = ['label' => $label, 'kg' => (float) $kg, 'price' => $price];
        }

        return $rows;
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
     * The "PERIODE PEMELIHARAAN" of a cycle, e.g. "NOVEMBER 2025 S.D JUNI 2026". The
     * period runs from the seed date to the end date of the cycle, or to the last
     * harvest of a cycle that is still running.
     */
    private function profitPeriod(FisheryPoolCycle $cycle): string
    {
        $start = $cycle->seed_date ?? $cycle->created_at ?? Carbon::now();
        $lastHarvest = $cycle->harvestItems()->max('harvest_date');
        $end = $cycle->end_date ?? ($lastHarvest !== null ? Carbon::parse($lastHarvest) : $start);

        return $this->formatMonthIDN($start).' S.D '.$this->formatMonthIDN($end);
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
            ->setPrintArea('F1:AL'.($lastRow + 1))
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
            'info' => [6, 8],      // F:H
            'biaya' => [9, 21],    // I:U
            'panen' => [22, 32],   // V:AF
            'profit' => [33, 35],  // AG:AI
            'fcr' => [36, 38],     // AJ:AL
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
            $sheet->mergeCells("F{$row}:AL{$row}");
        }
    
        $sheet->setCellValue("F{$titleRow}", 'REKAPITULASI USAHA KOLAM IKAN PATIN PEMBESARAN');
        $sheet->setCellValue('F'.($titleRow + 1), $periodLabel);
    
        $sheet->getStyle("F{$titleRow}:AL".($titleRow + 1))->getFont()->setName('Arial')->setSize(12)->setBold(true);
        $align("F{$titleRow}:AL".($titleRow + 1), Alignment::HORIZONTAL_CENTER);
    
        // --- Font for the whole table ---
        $sheet->getStyle("F{$headerRow}:AL{$totalRow}")->getFont()->setName('Arial')->setSize(11);
    
        // --- Header ---
        $sheet->getRowDimension($headerRow)->setRowHeight(self::RECAP_HEADER_FIRST_ROW_HEIGHT);
        $sheet->getRowDimension($headerRow2)->setRowHeight(self::RECAP_HEADER_SECOND_ROW_HEIGHT);
    
        foreach (['F', 'G', 'H'] as $column) {
            $sheet->mergeCells("{$column}{$headerRow}:{$column}{$headerRow2}");
        }
    
        $sheet->mergeCells("I{$headerRow}:U{$headerRow}");
        $sheet->mergeCells("I{$headerRow2}:O{$headerRow2}");
        $sheet->mergeCells("R{$headerRow2}:U{$headerRow2}");
        $sheet->mergeCells("V{$headerRow}:AF{$headerRow}");
        $sheet->mergeCells("V{$headerRow2}:Z{$headerRow2}");
        $sheet->mergeCells("AC{$headerRow2}:AF{$headerRow2}");
        $sheet->mergeCells("AG{$headerRow}:AI{$headerRow2}");
        $sheet->mergeCells("AJ{$headerRow}:AL{$headerRow2}");
    
        $sheet->setCellValue("F{$headerRow}", 'NO.');
        $sheet->setCellValue("G{$headerRow}", 'KOLAM');
        $sheet->setCellValue("H{$headerRow}", 'SUMBER BIBIT');
        $sheet->setCellValue("I{$headerRow}", 'BIAYA');
        $sheet->setCellValue("I{$headerRow2}", 'Uraian');
        $sheet->setCellValue("P{$headerRow2}", 'Volume');
        $sheet->setCellValue("Q{$headerRow2}", 'Harga');
        $sheet->setCellValue("R{$headerRow2}", 'Jumlah');
        $sheet->setCellValue("V{$headerRow}", 'PANEN (Kg)');
        $sheet->setCellValue("V{$headerRow2}", 'Uraian');
        $sheet->setCellValue("AA{$headerRow2}", 'Volume');
        $sheet->setCellValue("AB{$headerRow2}", 'Harga');
        $sheet->setCellValue("AC{$headerRow2}", 'Jumlah');
        $sheet->setCellValue("AG{$headerRow}", 'KEUNTUNGAN (Rp)');
        $sheet->setCellValue("AJ{$headerRow}", 'FCR (%)');
    
        $align("F{$headerRow}:AL{$headerRow2}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);
    
        // --- Body rows ---
        $seedDate = $cycle->seed_date;
    
        for ($index = 0; $index < $bodyRows; $index++) {
            $row = $firstRow + $index;
    
            foreach (["I{$row}:O{$row}", "R{$row}:U{$row}", "V{$row}:Z{$row}", "AC{$row}:AF{$row}"] as $range) {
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
    
                $sheet->setCellValue("I{$row}", $description);
                $sheet->setCellValue("P{$row}", (float) $expense->volume);
                $sheet->getStyle("P{$row}")->getNumberFormat()
                    ->setFormatCode($this->recapQuantityFormat((float) $expense->volume));
                $sheet->setCellValue("Q{$row}", (float) $expense->unit_price);
                $sheet->setCellValue("R{$row}", "=P{$row}*Q{$row}");
    
                $lines = max($lines, (int) ceil(mb_strlen($description) / self::RECAP_EXPENSE_CHARS_PER_LINE));
            }
    
            // Right: harvest (volume in Kg = timbang x scale + extra kg of its items)
            if ($harvest = $harvests->get($index)) {
                $kgPerScale = (float) ($harvest->scale ?: self::HARVEST_KG_PER_TIMBANG);
                $volume = (float) $harvest->harvestItems->sum(
                    fn ($item) => ((float) $item->scale_count * $kgPerScale) + (float) $item->extra_kg
                );
                $label = trim((string) $harvest->label);
    
                $sheet->setCellValue("V{$row}", $label);
                $sheet->setCellValue("AA{$row}", $volume);
                $sheet->setCellValue("AB{$row}", (float) $harvest->price);
                $sheet->setCellValue("AC{$row}", "=AA{$row}*AB{$row}");
    
                $lines = max($lines, (int) ceil(mb_strlen($label) / self::RECAP_HARVEST_CHARS_PER_LINE));
            }
    
            $sheet->getRowDimension($row)->setRowHeight(max(self::RECAP_DATA_ROW_HEIGHT, $lines * self::RECAP_DATA_ROW_HEIGHT));
        }
    
        $align("I{$firstRow}:O{$lastDataRow}", Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_CENTER, true);
        $align("P{$firstRow}:P{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_QTY_FORMAT);
        $align("Q{$firstRow}:U{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
        $align("V{$firstRow}:Z{$lastDataRow}", Alignment::HORIZONTAL_LEFT, Alignment::VERTICAL_CENTER, true);
        $align("AA{$firstRow}:AF{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
    
        // NO. / KOLAM / SUMBER BIBIT: written once, spanning the whole body
        foreach (['F', 'G', 'H'] as $column) {
            $sheet->mergeCells("{$column}{$firstRow}:{$column}{$lastDataRow}");
        }
    
        $sheet->setCellValue("F{$firstRow}", $number);
        $sheet->setCellValue("G{$firstRow}", (string) $cycle->label);
        $sheet->setCellValue("H{$firstRow}", $seedDate ? $this->formatDateIDN($seedDate) : '-');
    
        $align("F{$firstRow}:H{$lastDataRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, true);
        $sheet->getStyle("F{$firstRow}:G{$firstRow}")->getFont()->setBold(true);
    
        // --- Keuntungan / FCR summary (top of the body, as in the template) ---
        $feedKg = $this->recapFeedKg($expenses);
    
        $summary = [
            // [first row, last row, label, value column(s), value, number format]
            ['AG', 'AH', 'AI', $firstRow, $firstRow + 2, 'Jumlah Panen', "=AC{$totalRow}"],
            ['AG', 'AH', 'AI', $firstRow + 3, $firstRow + 4, 'Jumlah Biaya', "=R{$totalRow}"],
            ['AJ', 'AK', 'AL', $firstRow, $firstRow + 2, 'Jumlah Pelet (Kg)', $feedKg],
            ['AJ', 'AK', 'AL', $firstRow + 3, $firstRow + 4, 'Jumlah Panen (Kg)', "=AA{$totalRow}"],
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
    
        foreach (["I{$totalRow}:O{$totalRow}", "R{$totalRow}:U{$totalRow}", "V{$totalRow}:Z{$totalRow}", "AC{$totalRow}:AF{$totalRow}", "AG{$totalRow}:AI{$totalRow}", "AJ{$totalRow}:AL{$totalRow}"] as $range) {
            $sheet->mergeCells($range);
        }
    
        $sheet->setCellValue("I{$totalRow}", 'JUMLAH');
        $sheet->setCellValue("R{$totalRow}", "=SUM(R{$firstRow}:R{$lastDataRow})");
        $sheet->setCellValue("V{$totalRow}", 'JUMLAH');
        $sheet->setCellValue("AA{$totalRow}", "=SUM(AA{$firstRow}:AA{$lastDataRow})");
        $sheet->setCellValue("AC{$totalRow}", "=SUM(AC{$firstRow}:AC{$lastDataRow})");
        // Keuntungan = jumlah panen - jumlah biaya; FCR as in the template = panen Kg / pelet Kg.
        $sheet->setCellValue("AG{$totalRow}", '=AI'.$firstRow.'-AI'.($firstRow + 3));
        $sheet->setCellValue("AJ{$totalRow}", "=IF(AL{$firstRow}>0,AL".($firstRow + 3)."/AL{$firstRow},0)");
    
        $sheet->getStyle("F{$totalRow}:AL{$totalRow}")->getFont()->setBold(true);
        $align("F{$totalRow}:AL{$totalRow}", Alignment::HORIZONTAL_CENTER, Alignment::VERTICAL_CENTER, false, self::RECAP_NUMBER_FORMAT);
        $align("I{$totalRow}:O{$totalRow}", Alignment::HORIZONTAL_CENTER);
        $align("V{$totalRow}:Z{$totalRow}", Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("AJ{$totalRow}:AL{$totalRow}")->getNumberFormat()->setFormatCode('0.00');
    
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
