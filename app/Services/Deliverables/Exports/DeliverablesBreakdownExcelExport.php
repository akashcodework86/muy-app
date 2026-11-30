<?php

namespace App\Services\Deliverables\Exports;

use App\Services\Deliverables\DeliverablesBreakdownCsvExport;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliverablesBreakdownExcelExport
{
    /** Styling every cell past this size exhausts typical PHP memory (CFA is 20k+ rows). */
    private const LIGHT_SHEET_ROW_THRESHOLD = 1500;

    /** @var list<string> */
    private array $usedSheetTitles = [];

    public function __construct(
        private readonly DeliverablesBreakdownCsvExport $csvExport,
    ) {}

    /**
     * @param  array<string, mixed>  $breakdown
     * @param  array<string, mixed>|null  $row
     * @param  array{scope_label?: string, period_label?: string}  $meta
     */
    public function download(array $breakdown, ?array $row, array $meta, string $serial): StreamedResponse
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(180);

        if (! DeliverablesExcelSupport::isAvailable()) {
            Log::warning('Deliverables breakdown export: using CSV fallback', [
                'serial' => $serial,
                'reason' => DeliverablesExcelSupport::availabilityIssue(),
            ]);

            return $this->csvExport->download($breakdown, $row, $meta, $serial);
        }

        $target = is_array($row) ? ($row['target'] ?? null) : null;
        $achievementPct = is_array($row) ? ($row['achievement_pct'] ?? null) : null;

        $this->usedSheetTitles = [];

        $spreadsheet = new Spreadsheet;
        $this->buildSummarySheet(
            $spreadsheet->getActiveSheet(),
            $breakdown,
            $meta,
            $serial,
            $target,
            $achievementPct,
        );

        $isReap = (string) ($breakdown['source_type'] ?? '') === 'reap_support_services';

        $this->writeDataSheet(
            $spreadsheet,
            'By District',
            $isReap
                ? ['District', 'Hub', 'Target', 'Normal REAP', 'REAP from acceleration', 'Achievement', 'Achievement %', 'Share %']
                : ['District', 'Hub', 'Target', 'Achievement', 'Achievement %', 'Share %'],
            collect($breakdown['by_district'] ?? [])->map(function ($item) use ($isReap) {
                $achievement = (int) ($item['achievement'] ?? $item['count'] ?? 0);
                $row = [
                    DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                    $item['target'] ?? '',
                ];
                if ($isReap) {
                    $row[] = array_key_exists('normal_count', $item) ? (int) $item['normal_count'] : $achievement;
                    $row[] = (int) ($item['acceleration_count'] ?? 0);
                }
                $row[] = $achievement;
                $row[] = isset($item['achievement_pct']) && $item['achievement_pct'] !== null ? ((int) $item['achievement_pct']).'%' : '';
                $row[] = ((int) ($item['share_pct'] ?? 0)).'%';

                return $row;
            })->all(),
            centerFromColumn: 'C',
        );

        $this->writeDataSheet(
            $spreadsheet,
            'By Month',
            $isReap
                ? ['Month', 'Normal REAP', 'REAP from acceleration', 'Count', 'Share %']
                : ['Month', 'Count', 'Share %'],
            collect($breakdown['by_month'] ?? [])->map(function ($item) use ($isReap) {
                $count = (int) ($item['count'] ?? 0);
                $row = [DeliverablesExcelSupport::sanitizeCell($item['month'] ?? '')];
                if ($isReap) {
                    $row[] = array_key_exists('normal_count', $item) ? (int) $item['normal_count'] : $count;
                    $row[] = (int) ($item['acceleration_count'] ?? 0);
                }
                $row[] = $count;
                $row[] = ((int) ($item['share_pct'] ?? 0)).'%';

                return $row;
            })->all(),
            centerFromColumn: 'B',
        );

        if (($breakdown['by_service'] ?? []) !== []) {
            $this->writeDataSheet(
                $spreadsheet,
                'By Service',
                $isReap
                    ? ['Service', 'Normal REAP', 'REAP from acceleration', 'Count', 'Share %']
                    : ['Service', 'Count', 'Share %'],
                collect($breakdown['by_service'])->map(function ($item) use ($isReap) {
                    $count = (int) ($item['count'] ?? 0);
                    $row = [DeliverablesExcelSupport::sanitizeCell($item['service'] ?? '')];
                    if ($isReap) {
                        $row[] = array_key_exists('normal_count', $item) ? (int) $item['normal_count'] : $count;
                        $row[] = (int) ($item['acceleration_count'] ?? 0);
                    }
                    $row[] = $count;
                    $row[] = ((int) ($item['share_pct'] ?? 0)).'%';

                    return $row;
                })->all(),
                centerFromColumn: 'B',
            );
        }

        [$recordHeaders, $recordRows] = $this->recordTable($breakdown);
        $this->writeDataSheet($spreadsheet, 'Records', $recordHeaders, $recordRows, centerFromColumn: 'A');

        $slug = str_replace('.', '-', $serial);
        $fileName = 'deliverables-breakdown-'.$slug.'-'.now()->format('Ymd-His').'.xlsx';

        return DeliverablesExcelSupport::streamDownload($spreadsheet, $fileName);
    }

    /**
     * @param  array<string, mixed>  $breakdown
     * @param  array{scope_label?: string, period_label?: string}  $meta
     */
    private function buildSummarySheet(
        Worksheet $sheet,
        array $breakdown,
        array $meta,
        string $serial,
        mixed $target,
        mixed $achievementPct,
    ): void {
        $sheet->setTitle(DeliverablesExcelSupport::uniqueSheetTitle('Summary', $this->usedSheetTitles));

        $indicatorName = DeliverablesExcelSupport::sanitizeCell($breakdown['name'] ?? '');
        $sheet->setCellValue('A1', 'Achievement breakdown');
        $sheet->mergeCells('A1:B1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => DeliverablesExcelSupport::HEADER_FILL],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        DeliverablesExcelSupport::writeMetaBlock($sheet, 3, [
            ['Indicator', $indicatorName],
            ['S.N.', $serial],
            ['Scope', $meta['scope_label'] ?? ''],
            ['Period', $meta['period_label'] ?? ''],
            ['Target', $target !== null ? (string) $target : '-'],
            ['Achievement', (string) (int) ($breakdown['total'] ?? 0)],
            ['Achievement %', $achievementPct !== null ? $achievementPct.'%' : '-'],
            ...((string) ($breakdown['source_type'] ?? '') === 'reap_support_services' ? [
                ['Normal REAP', (string) (int) ($breakdown['normal_total'] ?? 0)],
                ['REAP from acceleration', (string) (int) ($breakdown['acceleration_total'] ?? 0)],
            ] : []),
            ['Source', DeliverablesExcelSupport::sanitizeCell($breakdown['source_type_label'] ?? '')],
            ['Generated at', now()->timezone(config('app.timezone'))->format('d M Y, g:i A T')],
        ]);

        DeliverablesExcelSupport::autoSizeColumns($sheet, 'A', 'B');
        $sheet->getColumnDimension('B')->setWidth(48);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function writeDataSheet(
        Spreadsheet $spreadsheet,
        string $title,
        array $headers,
        array $rows,
        string $centerFromColumn = 'A',
    ): void {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle(DeliverablesExcelSupport::uniqueSheetTitle($title, $this->usedSheetTitles));

        $lastCol = DeliverablesExcelSupport::writeTableHeader($sheet, 1, $headers);

        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A2');
            $lastRow = count($rows) + 1;
            $large = count($rows) > self::LIGHT_SHEET_ROW_THRESHOLD;

            if (! $large) {
                DeliverablesExcelSupport::applyDataRowBorders($sheet, 'A2:'.$lastCol.$lastRow);

                $centerStart = ord($centerFromColumn);
                $centerEnd = ord($lastCol);
                if (strlen($centerFromColumn) === 1 && strlen($lastCol) === 1 && $centerEnd >= $centerStart) {
                    for ($code = $centerStart; $code <= $centerEnd; $code++) {
                        $col = chr($code);
                        $sheet->getStyle($col.'2:'.$col.$lastRow)
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }
            }
        }

        if (count($rows) > self::LIGHT_SHEET_ROW_THRESHOLD) {
            DeliverablesExcelSupport::setFixedColumnWidths($sheet, $lastCol, 18);
        } else {
            DeliverablesExcelSupport::autoSizeColumns($sheet, 'A', $lastCol);
        }
    }

    /**
     * @param  array<string, mixed>  $breakdown
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function recordTable(array $breakdown): array
    {
        $sourceType = (string) ($breakdown['source_type'] ?? '');
        $isFemaleParticipants = in_array($sourceType, ['field_work_participants', 'field_visit_participants'], true);
        $isFieldWorkshops = in_array($sourceType, ['field_work_workshops', 'field_visit_sessions'], true);
        $isBstParticipants = $sourceType === 'bst_participants';

        if ($isBstParticipants) {
            $headers = ['#', 'Incubatee Name', 'Application No.', 'District', 'Hub', 'Sessions Attended', 'Session Count'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                (int) ($item['session_count'] ?? 0),
            ])->all();
        } elseif ($isFemaleParticipants) {
            $headers = ['#', 'Participant Name', 'Gender', 'District', 'Hub', 'Gram Panchayat / Mobile', 'Workshop Ref', 'Visit Date'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                'Female',
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
            ])->all();
        } elseif ($isFieldWorkshops) {
            $headers = ['#', 'Reference', 'Type', 'Area / Block', 'District', 'Hub', 'Date'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
            ])->all();
        } elseif ($sourceType === 'market_linkage_incubatees') {
            return $this->marketLinkageRecordTable($breakdown);
        } elseif ($sourceType === 'reap_support_services') {
            $headers = ['#', 'Reference', 'Applicant', 'Gender', 'Mobile', 'Village', 'Block', 'District', 'Hub', 'Source', 'Service', 'Status', 'Applied amount', 'Date'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['gender'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['phone'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['village'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['block'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['reap_source_label'] ?? 'Normal REAP'),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['status'] ?? ''),
                (float) ($item['applied_amount'] ?? 0),
                DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
            ])->all();
        } elseif ($sourceType === 'potential_lakhpati_onboarding_count') {
            $headers = ['#', 'Reference', 'Applicant', 'Gender', 'District', 'Hub', 'Service', 'Status', 'Date'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['gender'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['status'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
            ])->all();
        } else {
            $headers = ['#', 'Reference', 'Applicant', 'District', 'Hub', 'Service', 'Status', 'Date'];
            $rows = collect($breakdown['records'] ?? [])->values()->map(fn ($item, $idx) => [
                $idx + 1,
                DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['service'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['status'] ?? ''),
                DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
            ])->all();
        }

        return [$headers, $rows];
    }

    /**
     * One Excel row per partner linkage so every stored field is exportable.
     *
     * @param  array<string, mixed>  $breakdown
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function marketLinkageRecordTable(array $breakdown): array
    {
        $headers = [
            '#',
            'Application No.',
            'Incubatee',
            'Phone',
            'Block',
            'District',
            'Hub',
            'Source',
            'Status',
            'Submitted by',
            'Submitted on',
            'Partner name',
            'Linkage mode',
            'Linkage date',
            'Link / URL',
            'Bill',
            'Bill file',
        ];

        $rows = [];
        $serial = 0;
        foreach (array_values($breakdown['records'] ?? []) as $item) {
            $serial++;
            $partners = is_array($item['partner_rows'] ?? null) && $item['partner_rows'] !== []
                ? $item['partner_rows']
                : [[
                    'partner_name' => $item['service'] ?? '',
                    'linkage_mode_label' => $item['linkage_mode'] ?? '',
                    'linkage_date_display' => '',
                    'link_url' => '',
                    'has_document' => false,
                    'document_name' => '',
                ]];

            $phone = trim((string) ($item['phone'] ?? ''));
            if ($phone !== '' && preg_match('/^[\d\s+\-]{10,}$/', $phone)) {
                $phone = "\t".$phone;
            }

            $source = (string) ($item['source'] ?? '');
            $sourceLabel = $source === 'service_case' ? 'Service case' : 'Market linkage';
            $status = trim((string) ($item['status'] ?? ''));
            $statusLabel = $status !== '' ? ucfirst(str_replace('_', ' ', $status)) : 'Approved';

            foreach ($partners as $partner) {
                $partner = is_array($partner) ? $partner : [];
                $rows[] = [
                    $serial,
                    DeliverablesExcelSupport::sanitizeCell($item['reference'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($item['applicant'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($phone),
                    DeliverablesExcelSupport::sanitizeCell($item['block'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($item['district'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($item['hub'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($sourceLabel),
                    DeliverablesExcelSupport::sanitizeCell($statusLabel),
                    DeliverablesExcelSupport::sanitizeCell($item['submitted_by'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($item['date'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($partner['partner_name'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($partner['linkage_mode_label'] ?? ($item['linkage_mode'] ?? '')),
                    DeliverablesExcelSupport::sanitizeCell($partner['linkage_date_display'] ?? ''),
                    DeliverablesExcelSupport::sanitizeCell($partner['link_url'] ?? ''),
                    ! empty($partner['has_document']) ? 'Yes' : 'No',
                    DeliverablesExcelSupport::sanitizeCell($partner['document_name'] ?? ''),
                ];
            }
        }

        return [$headers, $rows];
    }
}
