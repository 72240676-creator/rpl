<?php

namespace App\Services;

use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class ExcelReportExporter
{
    /**
     * Membuat file Microsoft Excel (.xlsx) asli dengan format tabel rapi,
     * header berwarna, kolom Dana Ditahan (Keep), border, autofilter, freeze header, dan baris total.
     */
    public function generateTransactionsWorkbook(
        Collection $transactions,
        float $totalPendapatan,
        int $totalPengisian,
        float $totalDayaKwh,
        ?string $startDate = null,
        ?string $endDate = null,
        float $totalDanaDitahan = 0.0
    ): string {
        $tempPath = tempnam(sys_get_temp_dir(), 'ev_report_') . '.xlsx';
        $zip = new ZipArchive();

        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->sheetXml(
                $transactions,
                $totalPendapatan,
                $totalPengisian,
                $totalDayaKwh,
                $startDate,
                $endDate,
                $totalDanaDitahan
            )
        );

        $zip->close();

        return $tempPath;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function strCell(string $ref, string $value, int $style): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $this->esc($value) . '</t></is></c>';
    }

    private function numCell(string $ref, float|int $value, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
    }

    private function formulaCell(string $ref, string $formula, float|int $cachedValue, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><f>' . $this->esc($formula) . '</f><v>' . $cachedValue . '</v></c>';
    }

    private function sheetXml(
        Collection $transactions,
        float $totalPendapatan,
        int $totalPengisian,
        float $totalDayaKwh,
        ?string $startDate,
        ?string $endDate,
        float $totalDanaDitahan
    ): string {
        $periode = match (true) {
            $startDate && $endDate => "{$startDate} s/d {$endDate}",
            $startDate !== null => "Mulai {$startDate}",
            $endDate !== null => "Sampai {$endDate}",
            default => 'Semua Periode',
        };
        $printedAt = now()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';

        $rows = [];

        // Row 1: Title Banner (A1:K1)
        $rows[] = '<row r="1" ht="30" customHeight="1">'
            . $this->strCell('A1', 'LAPORAN TRANSAKSI & PENDAPATAN SPKLU - EV CHARGE', 1)
            . $this->strCell('B1', '', 1) . $this->strCell('C1', '', 1) . $this->strCell('D1', '', 1)
            . $this->strCell('E1', '', 1) . $this->strCell('F1', '', 1) . $this->strCell('G1', '', 1)
            . $this->strCell('H1', '', 1) . $this->strCell('I1', '', 1) . $this->strCell('J1', '', 1)
            . $this->strCell('K1', '', 1)
            . '</row>';

        // Row 2: Subtitle / Metadata (A2:K2)
        $rows[] = '<row r="2" ht="20" customHeight="1">'
            . $this->strCell('A2', "Periode: {$periode}   |   Dicetak pada: {$printedAt}   |   PT Sumber Jaya Rejeki", 2)
            . '</row>';

        // Row 3: Blank spacer
        $rows[] = '<row r="3" ht="10" customHeight="1"></row>';

        // Row 4: Summary KPI Bar across A4:K4
        $rows[] = '<row r="4" ht="22" customHeight="1">'
            . $this->strCell('A4', 'Ringkasan:', 3)
            . $this->strCell('B4', 'Total Pendapatan', 3)
            . $this->numCell('C4', round($totalPendapatan, 2), 4)
            . $this->strCell('D4', 'Dana Ditahan (Hold)', 25)
            . $this->numCell('E4', round($totalDanaDitahan, 2), 26)
            . $this->strCell('F4', 'Total Sesi', 3)
            . $this->numCell('G4', $totalPengisian, 6)
            . $this->strCell('H4', 'Total Daya', 3)
            . $this->numCell('I4', round($totalDayaKwh, 2), 5)
            . $this->strCell('J4', 'Jumlah Data', 3)
            . $this->numCell('K4', $transactions->count(), 6)
            . '</row>';

        // Row 5: Blank spacer
        $rows[] = '<row r="5" ht="12" customHeight="1"></row>';

        // Row 6: Table Header (A6:K6)
        $headers = [
            'A' => 'No',
            'B' => 'No. Invoice',
            'C' => 'Tipe Transaksi',
            'D' => 'Nama Pengguna',
            'E' => 'Lokasi SPKLU',
            'F' => 'Daya (kWh)',
            'G' => 'Metode Pembayaran',
            'H' => 'Dana Ditahan / Keep (Rp)',
            'I' => 'Nominal (Rp)',
            'J' => 'Status',
            'K' => 'Tanggal & Waktu (WIB)',
        ];

        $headerCells = '';
        foreach ($headers as $col => $title) {
            $headerCells .= $this->strCell($col . '6', $title, 7);
        }
        $rows[] = '<row r="6" ht="28" customHeight="1">' . $headerCells . '</row>';

        // Data rows starting at Row 7
        $rowNum = 7;
        $sumKwh = 0.0;
        $sumAmount = 0.0;
        $index = 1;

        foreach ($transactions as $trx) {
            $isZebra = ($index % 2 === 0);
            $textStyle = $isZebra ? 9 : 8;
            $centerStyle = $isZebra ? 11 : 10;
            $currStyle = $isZebra ? 13 : 12;
            $kwhStyle = $isZebra ? 15 : 14;
            $keepStyle = $isZebra ? 28 : 27;

            $invoice = $trx->displayInvoiceNumber();
            $category = $trx->reportCategory();
            $typeLabel = $trx->reportTypeLabel();
            $typeStyle = match ($category) {
                'topup' => 23,
                'refund', 'reward' => 24,
                'hold' => 17,
                default => 16,
            };

            $userName = $trx->user->nama ?? $trx->chargingSession->user->nama ?? 'Pengguna';
            $lokasi = $trx->chargingSession->charger->location->nama_lokasi
                ?? ($trx->type === 'topup' ? 'Isi Saldo E-Wallet' : ($trx->type === 'reward' ? 'Tukar Poin Reward' : '-'));

            $kwh = $trx->chargingSession ? (float) ($trx->chargingSession->energy_consumed_kwh ?? 0) : 0.0;
            $keptAmount = $trx->keptAmount();
            $amount = (float) ($trx->amount ?? 0);
            $metode = strtoupper(in_array($trx->type, ['topup', 'reward'], true) ? ($trx->description ?? 'E-Wallet') : ($trx->payment_method ?? '-'));
            $statusUpper = strtoupper((string) ($trx->status ?? '-'));
            $statusLower = strtolower((string) ($trx->status ?? ''));

            $statusStyle = match ($statusLower) {
                'paid', 'success', 'completed' => 16,
                'pending' => 17,
                default => 18,
            };

            $waktu = $trx->created_at
                ? $trx->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i:s')
                : '-';

            $sumKwh += $kwh;
            $sumAmount += $amount;

            $keepCellXml = $keptAmount !== null
                ? $this->numCell('H' . $rowNum, round($keptAmount, 2), $keepStyle)
                : $this->strCell('H' . $rowNum, '-', $centerStyle);

            $rows[] = '<row r="' . $rowNum . '" ht="21" customHeight="1">'
                . $this->numCell('A' . $rowNum, $index, $centerStyle)
                . $this->strCell('B' . $rowNum, $invoice, $textStyle)
                . $this->strCell('C' . $rowNum, $typeLabel, $typeStyle)
                . $this->strCell('D' . $rowNum, $userName, $textStyle)
                . $this->strCell('E' . $rowNum, $lokasi, $textStyle)
                . $this->numCell('F' . $rowNum, round($kwh, 2), $kwhStyle)
                . $this->strCell('G' . $rowNum, $metode, $centerStyle)
                . $keepCellXml
                . $this->numCell('I' . $rowNum, round($amount, 2), $currStyle)
                . $this->strCell('J' . $rowNum, $statusUpper, $statusStyle)
                . $this->strCell('K' . $rowNum, $waktu, $centerStyle)
                . '</row>';

            $rowNum++;
            $index++;
        }

        $lastDataRow = $rowNum - 1;
        $merges = [
            'A1:K1',
            'A2:K2',
        ];

        // Total Row
        if ($transactions->count() > 0) {
            $totalRow = $rowNum;
            $rows[] = '<row r="' . $totalRow . '" ht="24" customHeight="1">'
                . $this->strCell('A' . $totalRow, 'TOTAL KESELURUHAN (' . $transactions->count() . ' Transaksi)', 19)
                . $this->strCell('B' . $totalRow, '', 19)
                . $this->strCell('C' . $totalRow, '', 19)
                . $this->strCell('D' . $totalRow, '', 19)
                . $this->strCell('E' . $totalRow, '', 19)
                . $this->formulaCell('F' . $totalRow, "SUM(F7:F{$lastDataRow})", round($sumKwh, 2), 21)
                . $this->strCell('G' . $totalRow, '', 22)
                . $this->strCell('H' . $totalRow, '-', 22)
                . $this->formulaCell('I' . $totalRow, "SUM(I7:I{$lastDataRow})", round($sumAmount, 2), 20)
                . $this->strCell('J' . $totalRow, '', 22)
                . $this->strCell('K' . $totalRow, '', 22)
                . '</row>';
            $merges[] = "A{$totalRow}:E{$totalRow}";
        } else {
            $rows[] = '<row r="7" ht="22" customHeight="1">'
                . $this->strCell('A7', 'Tidak ada data transaksi pada periode yang dipilih.', 10)
                . $this->strCell('B7', '', 10) . $this->strCell('C7', '', 10) . $this->strCell('D7', '', 10)
                . $this->strCell('E7', '', 10) . $this->strCell('F7', '', 10) . $this->strCell('G7', '', 10)
                . $this->strCell('H7', '', 10) . $this->strCell('I7', '', 10) . $this->strCell('J7', '', 10)
                . $this->strCell('K7', '', 10)
                . '</row>';
            $merges[] = 'A7:K7';
            $lastDataRow = 7;
        }

        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        $autoFilterXml = '<autoFilter ref="A6:K' . $lastDataRow . '"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
            . '<pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . '<cols>'
            . '<col min="1" max="1" width="7" customWidth="1"/>'
            . '<col min="2" max="2" width="26" customWidth="1"/>'
            . '<col min="3" max="3" width="16" customWidth="1"/>'
            . '<col min="4" max="4" width="22" customWidth="1"/>'
            . '<col min="5" max="5" width="30" customWidth="1"/>'
            . '<col min="6" max="6" width="15" customWidth="1"/>'
            . '<col min="7" max="7" width="24" customWidth="1"/>'
            . '<col min="8" max="8" width="22" customWidth="1"/>'
            . '<col min="9" max="9" width="18" customWidth="1"/>'
            . '<col min="10" max="10" width="14" customWidth="1"/>'
            . '<col min="11" max="11" width="22" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . implode('', $rows) . '</sheetData>'
            . $autoFilterXml
            . $mergeXml
            . '<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <numFmts count="2">
        <numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>
        <numFmt numFmtId="165" formatCode="#,##0.00&quot; kWh&quot;"/>
    </numFmts>
    <fonts count="10">
        <font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>
        <font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
        <font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FF047857"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFB45309"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FF6D28D9"/><name val="Calibri"/></font>
    </fonts>
    <fills count="10">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFEDE9FE"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="3">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FFCBD5E1"/></left>
            <right style="thin"><color rgb="FFCBD5E1"/></right>
            <top style="thin"><color rgb="FFCBD5E1"/></top>
            <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
            <diagonal/>
        </border>
        <border>
            <left style="thin"><color rgb="FF047857"/></left>
            <right style="thin"><color rgb="FF047857"/></right>
            <top style="medium"><color rgb="FF047857"/></top>
            <bottom style="medium"><color rgb="FF047857"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="29">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="164" fontId="5" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="165" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="165" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="7" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="164" fontId="5" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="165" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="4" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="8" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="9" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
        <xf numFmtId="164" fontId="6" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="164" fontId="6" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="164" fontId="6" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    </cellXfs>
</styleSheet>
XML;
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="Laporan Transaksi" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML;
    }
}
