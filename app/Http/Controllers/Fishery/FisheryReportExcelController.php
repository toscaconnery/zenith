<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryExpense;
use App\Models\FisheryHarvest;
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
            ->with('pool')
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $expenses = $cycle->expenses()
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BIAYA');

        $this->buildExpenseSheet(
            $sheet,
            $cycle->label,
            $cycle->seed_date,
            $expenses,
            $request->user()->name ?: 'ADMIN',
        );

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
            ->with('pool')
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        // The report lists the big-fish harvests only, like the original report did.
        $harvestItems = $cycle->harvestItems()
            ->where('category', 'besar')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PANEN');

        $this->buildHarvestSheet($sheet, $cycle->label, $harvestItems);

        $fileName = "Panen {$cycle->label}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);

            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Draw the "PANEN" worksheet, mirroring excel/Panen.xlsx: a two-row header
     * with every cell outlined in thin borders, Calibri fonts and the
     * "timbang -> kg" conversion (one timbang equals 45 kg).
     *
     * @param  Collection<int, FisheryHarvest>  $harvests
     */
    private function buildHarvestSheet(Worksheet $sheet, string $cycleLabel, Collection $harvestItems): void
    {
        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FF000000']];
        $none = ['borderStyle' => Border::BORDER_NONE];

        // --- Column widths ---
        foreach (self::HARVEST_COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(15);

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
        $titleRow = self::HARVEST_TITLE_ROW;
        $sheet->getRowDimension($titleRow)->setRowHeight(self::HARVEST_TITLE_ROW_HEIGHT);
        $sheet->mergeCells("A{$titleRow}:H{$titleRow}");
        $sheet->setCellValue("A{$titleRow}", "RINCIAN PANEN KOLAM {$cycleLabel}");

        $sheet->getStyle("A{$titleRow}:H{$titleRow}")->getFont()
            ->setName('Calibri')->setSize(14)->setBold(true);
        $sheet->getStyle("A{$titleRow}:H{$titleRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // --- Two-row header (rows 4 and 5) ---
        $firstHeaderRow = self::HARVEST_HEADER_ROW;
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

        // --- Harvest rows ---
        $startRow = self::HARVEST_FIRST_DATA_ROW;
        $rowNo = $startRow;

        foreach ($harvestItems as $index => $harvest) {
            $sheet->getRowDimension($rowNo)->setRowHeight(self::HARVEST_DATA_ROW_HEIGHT);

            $sheet->setCellValue("A{$rowNo}", $index + 1);
            $sheet->setCellValue("B{$rowNo}", $harvest->harvest_date ? $this->formatDateWithDayIDN($harvest->harvest_date) : '-');
            $sheet->setCellValue("C{$rowNo}", $harvest->name);
            $sheet->setCellValue("D{$rowNo}", (float) $harvest->scale_count);
            $sheet->setCellValue("E{$rowNo}", 'Timbang');
            $sheet->setCellValue("F{$rowNo}", (float) $harvest->extra_kg);
            $sheet->setCellValue("G{$rowNo}", 'Kg');
            $sheet->setCellValue("H{$rowNo}", '=('."D{$rowNo}*".self::HARVEST_KG_PER_TIMBANG.')+F'.$rowNo);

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
        $sheet->getRowDimension($rowNo)->setRowHeight(self::HARVEST_DATA_ROW_HEIGHT);

        $sheet->mergeCells("B{$rowNo}:C{$rowNo}");
        $sheet->setCellValue("B{$rowNo}", 'JUMLAH KOLAM');
        $sheet->setCellValue("D{$rowNo}", "=SUM(D{$startRow}:D{$lastDataRow})");
        $sheet->setCellValue("E{$rowNo}", 'Timbang');
        $sheet->setCellValue("F{$rowNo}", "=SUM(F{$startRow}:F{$lastDataRow})");
        $sheet->setCellValue("G{$rowNo}", 'Kg');
        $sheet->setCellValue("H{$rowNo}", "=SUM(H{$startRow}:H{$lastDataRow})");

        $style = $sheet->getStyle("A{$rowNo}:H{$rowNo}");
        $style->getFont()->setName('Calibri')->setSize(12)->setBold(true);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("E{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("G{$rowNo}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("H{$rowNo}")->getNumberFormat()->setFormatCode(self::KG_FORMAT);

        $borderTableRow($rowNo);

        // --- Page setup ---
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:H'.($rowNo + 2))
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
     * Draw the "BIAYA" worksheet.
     *
     * The layout, fonts, number formats and — most visibly — the borders mirror
     * excel/Biaya.xlsx, the workbook produced by the original Node/ExcelJS
     * implementation of this report.
     *
     * @param  Collection<int, FisheryExpense>  $expenses
     */
    private function buildExpenseSheet(
        Worksheet $sheet,
        string $cycleLabel,
        ?Carbon $seedDate,
        Collection $expenses,
        string $userName,
    ): void {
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
        for ($rowNo = 1; $rowNo <= self::SPACER_ROWS; $rowNo++) {
            $sheet->getRowDimension($rowNo)->setRowHeight(self::SPACER_ROW_HEIGHT);
        }

        // --- Column widths ---
        foreach (self::COLUMN_WIDTHS as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        // --- Title ---
        $sheet->getRowDimension(self::TITLE_ROW)->setRowHeight(self::TITLE_ROW_HEIGHT);
        $sheet->mergeCells('A'.self::TITLE_ROW.':X'.self::TITLE_ROW);
        $sheet->setCellValue('A'.self::TITLE_ROW, 'BIAYA DAN PENGGUNAAN PAKAN KOLAM IKAN');

        $titleRange = 'A'.self::TITLE_ROW.':X'.self::TITLE_ROW;
        $sheet->getStyle($titleRange)->getFont()->setName('Arial')->setSize(14)->setBold(true);
        $sheet->getStyle($titleRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // --- Pool info ---
        $sheet->setCellValue('A9', 'NAMA KOLAM');
        $sheet->setCellValue('F9', ":  {$cycleLabel}");
        $sheet->setCellValue('A10', 'TGL. MASUK BIBIT');
        $sheet->setCellValue('F10', ':  '.($seedDate ? $this->formatDateIDN($seedDate) : '-'));

        $fontRange('A9:A10');
        $fontRange('F9:F10');

        // --- Header row ---
        $headerRow = self::HEADER_ROW;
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

        foreach ($headers as [$from, $to, $label]) {
            if ($from !== $to) {
                $sheet->mergeCells("{$from}{$headerRow}:{$to}{$headerRow}");
            }

            $sheet->setCellValue("{$from}{$headerRow}", $label);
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
        $startRow = self::FIRST_DATA_ROW;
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

        // --- Page setup ---
        $sheet->getDefaultRowDimension()->setRowHeight(self::DEFAULT_ROW_HEIGHT);

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setPrintArea('A1:X50')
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
     * Format a date as an Indonesian long date, e.g. "12 September 2026".
     */
    private function formatDateIDN(Carbon $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->day.' '.$months[$date->month].' '.$date->year;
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
}
