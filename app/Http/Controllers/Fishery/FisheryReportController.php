<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryExpense;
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

class FisheryReportController extends Controller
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

    /**
     * Download an XLSX expense (biaya) report for a fishery pool cycle
     * owned by the authenticated user.
     *
     * URL: GET /v1/fishery/report/expense/{cycleId}
     */
    public function expenseReport(Request $request, int $cycleId): Response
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
}
