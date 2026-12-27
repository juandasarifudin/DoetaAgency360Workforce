<?php

namespace App\Services;

use App\Models\Payroll;
use App\Models\PayrollBatch;
use Illuminate\Support\Collection;

class PayrollExcelExportService
{
    /**
     * Build SpreadsheetML (Excel 2003 XML) with sheets: Daily Report (per date), Summary, Payment List.
     * Opens in Excel. No ZipArchive dependency.
     */
    public function buildBatchXml(PayrollBatch $batch, Collection $rows): string
    {
        $rows = $rows->sortBy([
            ['work_date', 'asc'],
            ['employee.full_name', 'asc'],
            ['id', 'asc'],
        ])->values();

        $byDate = $rows->groupBy(fn (Payroll $p) => $p->work_date?->format('Y-m-d') ?? 'unknown');

        $worksheets = '';
        foreach ($byDate as $date => $items) {
            $sheetName = $this->sheetNameForDate($date);
            $worksheets .= $this->dailyReportSheet($sheetName, $items);
        }

        if ($worksheets === '') {
            $worksheets .= $this->dailyReportSheet('No Data', collect());
        }

        $worksheets .= $this->summarySheet($batch, $byDate);
        $worksheets .= $this->paymentListSheet($batch, $byDate);

        $created = now()->format('Y-m-d\TH:i:s');

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
            . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:html="http://www.w3.org/TR/REC-html40">'
            . '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">'
            . '<Author>Doeta 360 Workforce</Author><Created>'.$created.'</Created></DocumentProperties>'
            . '<Styles>'
            . '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Bottom"/><Font ss:FontName="Calibri" ss:Size="11"/></Style>'
            . '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#D9D9D9" ss:Pattern="Solid"/><Borders>'
            . '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '</Borders><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/></Style>'
            . '<Style ss:ID="Cell"><Borders>'
            . '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '</Borders><Alignment ss:Vertical="Center"/></Style>'
            . '<Style ss:ID="CellNum"><NumberFormat ss:Format="#,##0"/><Borders>'
            . '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '</Borders><Alignment ss:Horizontal="Right" ss:Vertical="Center"/></Style>'
            . '<Style ss:ID="Total"><Font ss:Bold="1"/><NumberFormat ss:Format="#,##0"/><Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/><Borders>'
            . '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '</Borders><Alignment ss:Horizontal="Right" ss:Vertical="Center"/></Style>'
            . '<Style ss:ID="TotalLabel"><Font ss:Bold="1"/><Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/><Borders>'
            . '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>'
            . '</Borders><Alignment ss:Horizontal="Center" ss:Vertical="Center"/></Style>'
            . '</Styles>'
            . $worksheets
            . '</Workbook>';
    }

    private function dailyReportSheet(string $sheetName, Collection $items): string
    {
        $headers = ['No.', 'Name', 'Section', 'Position', 'Total Hour', 'Working Daily', 'Over Time', 'Wage Per Day', 'Wage Per Hour', 'Sub Total Gross', 'Total Hour Night', 'Working Night', 'Over Time Night', 'Wage Per Day Night', 'Wage Per Hour Night', 'Sub Total Gross Night', 'Administrasi', 'Take Home Pay'];

        $xml = '<Worksheet ss:Name="'.$this->xml($sheetName).'"><Table>';
        $xml .= $this->cols([35,160,110,100,60,70,60,90,90,100,70,70,70,100,100,110,80,110]);
        $xml .= $this->row($headers, 'Header');

        $totals = $this->emptyTotals();
        $no = 1;
        foreach ($items as $p) {
            $r = $this->mapPayrollRow($p);
            $this->accumulate($totals, $r);
            $xml .= $this->row([
                $no++,
                $r['name'],
                $r['section'],
                $r['position'],
                $r['total_hour_day'],
                $r['working_daily'],
                $r['overtime_day'],
                $r['wage_per_day'],
                $r['wage_per_hour'],
                $r['subtotal_day'],
                $r['total_hour_night'],
                $r['working_night'],
                $r['overtime_night'],
                $r['wage_per_day_night'],
                $r['wage_per_hour_night'],
                $r['subtotal_night'],
                $r['administrasi'],
                $r['take_home_pay'],
            ], null, [0,1,2,3]);
            // row types: index based; 1,2,3 are strings
        }

        $xml .= $this->totalRow('TOTAL', $totals);
        $xml .= '</Table></Worksheet>';
        return $xml;
    }

    private function summarySheet(PayrollBatch $batch, Collection $byDate): string
    {
        $headers = ['No.', 'Payment Date', 'Total Hour', 'Working Daily', 'Over Time', 'Wage Per Day', 'Wage Per Hour', 'Sub Total Gross', 'Total Hour Night', 'Working Night', 'Over Time Night', 'Wage Per Day Night', 'Wage Per Hour Night', 'Sub Total Gross Night', 'Administrasi', 'Take Home Pay'];
        $xml = '<Worksheet ss:Name="Summary"><Table>';
        $xml .= $this->cols([35,100,70,70,70,100,90,110,70,70,70,110,100,120,90,120]);
        $xml .= $this->row($headers, 'Header');

        $grand = $this->emptyTotals();
        $no = 1;
        foreach ($byDate as $date => $items) {
            $dayTotals = $this->emptyTotals();
            foreach ($items as $p) {
                $this->accumulate($dayTotals, $this->mapPayrollRow($p));
            }
            $this->accumulateTotals($grand, $dayTotals);
            $xml .= $this->row([
                $no++,
                $this->formatDate($date),
                $dayTotals['total_hour_day'],
                $dayTotals['working_daily'],
                $dayTotals['overtime_day'],
                $dayTotals['wage_per_day'],
                $dayTotals['wage_per_hour'],
                $dayTotals['subtotal_day'],
                $dayTotals['total_hour_night'],
                $dayTotals['working_night'],
                $dayTotals['overtime_night'],
                $dayTotals['wage_per_day_night'],
                $dayTotals['wage_per_hour_night'],
                $dayTotals['subtotal_night'],
                $dayTotals['administrasi'],
                $dayTotals['take_home_pay'],
            ], null, [1]);
        }

        // totals row (rates columns left blank in total)
        $xml .= '<Row>'
            . $this->cell('TOTAL', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($grand['total_hour_day'], 'Total')
            . $this->numCell($grand['working_daily'], 'Total')
            . $this->numCell($grand['overtime_day'], 'Total')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($grand['subtotal_day'], 'Total')
            . $this->numCell($grand['total_hour_night'], 'Total')
            . $this->numCell($grand['working_night'], 'Total')
            . $this->numCell($grand['overtime_night'], 'Total')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($grand['subtotal_night'], 'Total')
            . $this->numCell($grand['administrasi'], 'Total')
            . $this->numCell($grand['take_home_pay'], 'Total')
            . '</Row>';
        $xml .= '</Table></Worksheet>';
        return $xml;
    }

    private function paymentListSheet(PayrollBatch $batch, Collection $byDate): string
    {
        $headers = ['No.', 'Date', 'Amount', 'Formula'];
        $xml = '<Worksheet ss:Name="Payment List"><Table>';
        $xml .= $this->cols([35,120,140,700]);
        $xml .= $this->row($headers, 'Header');

        $no = 1;
        $grand = 0;
        foreach ($byDate as $date => $items) {
            $amount = (int) $items->sum('client_total_amount');
            $grand += $amount;

            $dayRows = $items->filter(fn ($p) => ! $p->is_night_shift);
            $nightRows = $items->filter(fn ($p) => $p->is_night_shift);
            $parts = [];
            if ($dayRows->count() > 0) {
                $dHours = $dayRows->sum(fn($p)=>intdiv((int)$p->actual_work_minutes,60));
                $dOt = (int) $dayRows->sum('client_ot_hours');
                $dAdmin = (int) $dayRows->sum('client_admin_fee');
                $dBase = (int) $dayRows->sum('client_base_amount');
                $dOtAmt = (int) $dayRows->sum('client_ot_amount');
                $dayRate = (int) ($dayRows->first()->client_ot_rate ?? app(PayrollConfigService::class)->config()['client_day_ot']);
                $parts[] = "Siang: {$dayRows->count()} org, base Rp ".number_format($dBase,0,',','.').", OT {$dOt} jam x Rp ".number_format($dayRate,0,',','.')." = Rp ".number_format($dOtAmt,0,',','.').", admin Rp ".number_format($dAdmin,0,',','.');
            }
            if ($nightRows->count() > 0) {
                $nOt = (int) $nightRows->sum('client_ot_hours');
                $nAdmin = (int) $nightRows->sum('client_admin_fee');
                $nBase = (int) $nightRows->sum('client_base_amount');
                $nOtAmt = (int) $nightRows->sum('client_ot_amount');
                $nightRate = (int) ($nightRows->first()->client_ot_rate ?? app(PayrollConfigService::class)->config()['client_night_ot']);
                $parts[] = "Malam: {$nightRows->count()} org, base Rp ".number_format($nBase,0,',','.').", OT {$nOt} jam x Rp ".number_format($nightRate,0,',','.')." = Rp ".number_format($nOtAmt,0,',','.').", admin Rp ".number_format($nAdmin,0,',','.');
            }
            $formula = implode(' | ', $parts);
            if ($formula === '') $formula = '-';

            $xml .= $this->row([$no++, $this->formatDate($date), $amount, $formula], null, [1,3]);
        }

        $xml .= '<Row>'
            . $this->cell('TOTAL', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($grand, 'Total')
            . $this->cell($this->rulesNote(), 'TotalLabel')
            . '</Row>';

        $xml .= '</Table></Worksheet>';
        return $xml;
    }

    /**
     * Resolve effective rules from the payroll's own rate_snapshot (so historical exports
     * keep their original rates), falling back to current Super Admin settings.
     *
     * @return array<string, int>
     */
    private function rulesFor(Payroll $p): array
    {
        $config = app(PayrollConfigService::class)->config();
        $decoded = json_decode((string) $p->rate_snapshot, true);
        $rules = is_array($decoded['rules'] ?? null) ? $decoded['rules'] : [];

        foreach ($config as $key => $default) {
            $config[$key] = (int) ($rules[$key] ?? $default);
        }

        return $config;
    }

    private function rulesNote(): string
    {
        $r = app(PayrollConfigService::class)->config();
        $fmt = static fn (int $v): string => number_format($v, 0, ',', '.');
        $night = sprintf('%02d:00', $r['night_start_hour']);

        return "Tarif siang: Rp{$fmt($r['client_day_base'])}/{$r['overtime_after_hours']} jam, OT Rp{$fmt($r['client_day_ot'])}/jam penuh ({$r['overtime_after_hours']} jam), admin Rp{$fmt($r['client_admin_fee'])}/kehadiran. "
            ."Malam (check-in >={$night}): Rp{$fmt($r['client_night_base'])}/{$r['overtime_after_hours']} jam, OT Rp{$fmt($r['client_night_ot'])}/jam penuh, admin Rp{$fmt($r['client_admin_fee'])}. "
            ."Durasi <{$r['prorated_under_hours']} jam prorata. Sumber: attendance final HRD (Submit to Payroll).";
    }

    private function mapPayrollRow(Payroll $p): array
    {
        $minutes = (int) $p->actual_work_minutes;
        $hours = intdiv($minutes, 60);
        $isNight = (bool) $p->is_night_shift;
        $r = $this->rulesFor($p);

        $workingHours = $hours < $r['prorated_under_hours'] ? $hours : min($hours, $r['overtime_after_hours']);
        $otHours = (int) $p->client_ot_hours;

        $row = [
            'name' => $p->employee?->full_name ?? '-',
            'section' => $p->division?->name ?? '-',
            'position' => '-', // not stored in current schema
            'total_hour_day' => $isNight ? 0 : $hours,
            'working_daily' => $isNight ? 0 : $workingHours,
            'overtime_day' => $isNight ? 0 : $otHours,
            'wage_per_day' => $isNight ? 0 : $r['client_day_base'],
            'wage_per_hour' => $isNight ? 0 : $r['client_day_ot'],
            'subtotal_day' => $isNight ? 0 : ((int)$p->client_base_amount + (int)$p->client_ot_amount),
            'total_hour_night' => $isNight ? $hours : 0,
            'working_night' => $isNight ? $workingHours : 0,
            'overtime_night' => $isNight ? $otHours : 0,
            'wage_per_day_night' => $isNight ? $r['client_night_base'] : 0,
            'wage_per_hour_night' => $isNight ? $r['client_night_ot'] : 0,
            'subtotal_night' => $isNight ? ((int)$p->client_base_amount + (int)$p->client_ot_amount) : 0,
            'administrasi' => (int) $p->client_admin_fee,
            'take_home_pay' => (int) $p->client_total_amount,
        ];
        return $row;
    }

    private function emptyTotals(): array
    {
        return [
            'total_hour_day' => 0, 'working_daily' => 0, 'overtime_day' => 0, 'wage_per_day' => 0, 'wage_per_hour' => 0, 'subtotal_day' => 0,
            'total_hour_night' => 0, 'working_night' => 0, 'overtime_night' => 0, 'wage_per_day_night' => 0, 'wage_per_hour_night' => 0, 'subtotal_night' => 0,
            'administrasi' => 0, 'take_home_pay' => 0,
        ];
    }

    private function accumulate(array &$totals, array $r): void
    {
        foreach ($this->emptyTotals() as $k => $_) {
            $totals[$k] += (int) ($r[$k] ?? 0);
        }
    }

    private function accumulateTotals(array &$grand, array $dayTotals): void
    {
        foreach ($this->emptyTotals() as $k => $_) {
            $grand[$k] += (int) ($dayTotals[$k] ?? 0);
        }
    }

    private function totalRow(string $label, array $t, bool $summary = false): string
    {
        // for summary: col1 label, col2 date label placeholder merged into label visual
        if ($summary) {
            return '<Row>'
                . $this->cell($label, 'TotalLabel')
                . $this->cell('', 'TotalLabel')
                . $this->numCell($t['total_hour_day'], 'Total')
                . $this->numCell($t['working_daily'], 'Total')
                . $this->numCell($t['overtime_day'], 'Total')
                . $this->numCell($t['wage_per_day'], 'Total')
                . $this->numCell($t['wage_per_hour'], 'Total')
                . $this->numCell($t['subtotal_day'], 'Total')
                . $this->numCell($t['total_hour_night'], 'Total')
                . $this->numCell($t['working_night'], 'Total')
                . $this->numCell($t['overtime_night'], 'Total')
                . $this->numCell($t['wage_per_day_night'], 'Total')
                . $this->numCell($t['wage_per_hour_night'], 'Total')
                . $this->numCell($t['subtotal_night'], 'Total')
                . $this->numCell($t['administrasi'], 'Total')
                . $this->numCell($t['take_home_pay'], 'Total')
                . '</Row>';
        }

        return '<Row>'
            . $this->cell($label, 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($t['total_hour_day'], 'Total')
            . $this->numCell($t['working_daily'], 'Total')
            . $this->numCell($t['overtime_day'], 'Total')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($t['subtotal_day'], 'Total')
            . $this->numCell($t['total_hour_night'], 'Total')
            . $this->numCell($t['working_night'], 'Total')
            . $this->numCell($t['overtime_night'], 'Total')
            . $this->cell('', 'TotalLabel')
            . $this->cell('', 'TotalLabel')
            . $this->numCell($t['subtotal_night'], 'Total')
            . $this->numCell($t['administrasi'], 'Total')
            . $this->numCell($t['take_home_pay'], 'Total')
            . '</Row>';
    }

    private function row(array $values, ?string $style = null, array $stringIndexes = []): string
    {
        $xml = '<Row>';
        foreach ($values as $i => $v) {
            $isString = in_array($i, $stringIndexes, true) || is_string($v) && !is_numeric($v);
            if ($style === 'Header') {
                $xml .= $this->cell((string)$v, 'Header');
            } elseif ($isString) {
                $xml .= $this->cell((string)$v, $style ?? 'Cell');
            } else {
                $xml .= $this->numCell((float)$v, $style ?? 'CellNum');
            }
        }
        $xml .= '</Row>';
        return $xml;
    }

    private function cols(array $widths): string
    {
        $xml = '';
        foreach ($widths as $w) {
            $xml .= '<Column ss:Width="'.$w.'"/>';
        }
        return $xml;
    }

    private function cell(string $value, string $style = 'Cell'): string
    {
        return '<Cell ss:StyleID="'.$style.'"><Data ss:Type="String">'.$this->xml($value).'</Data></Cell>';
    }

    private function numCell(float|int $value, string $style = 'CellNum'): string
    {
        $n = is_float($value) ? $value : (int)$value;
        return '<Cell ss:StyleID="'.$style.'"><Data ss:Type="Number">'.$n.'</Data></Cell>';
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function formatDate(string $date): string
    {
        try {
            return \Illuminate\Support\Carbon::parse($date)->format('d M Y');
        } catch (\Throwable $e) {
            return $date;
        }
    }

    private function sheetNameForDate(string $date): string
    {
        try {
            $d = \Illuminate\Support\Carbon::parse($date);
            // "1 Dec", "2 Dec" style (Excel sheet name max 31 chars)
            return $d->format('j M');
        } catch (\Throwable $e) {
            return substr($date, 0, 31);
        }
    }
}

