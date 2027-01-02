<?php

declare(strict_types=1);

namespace App\Exports\Notice;

use App\DTOs\NoticeExportData;
use App\DTOs\NoticeLotExportData;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

class NoticeCsvExport implements NoticeExporter
{
    public function render(NoticeExportData $data): string
    {
        $sheet = new class ($this->rows($data)) implements FromArray, WithHeadings, WithCustomCsvSettings {
            public function __construct(private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return [
                    'Oznámenie', 'Názov', 'Obstarávateľ', 'IČO obstarávateľa', 'Časť', 'Názov časti',
                    'Predpokladaná hodnota', 'Mena', 'Výsledok', 'Poradie', 'Uchádzač',
                    'Hodnota ponuky', 'Mena ponuky', 'Víťaz', 'Dodávatelia', 'Vysúťažené sumy',
                ];
            }

            public function getCsvSettings(): array
            {
                return ['delimiter' => ';', 'use_bom' => true];
            }
        };

        return ExcelFacade::raw($sheet, Excel::CSV);
    }

    private function rows(NoticeExportData $data): array
    {
        return $data->lots->flatMap(function (NoticeLotExportData $item) use ($data) {
            $tenders = $item->tenders->isEmpty() ? collect([null]) : $item->tenders;
            $buyer = $data->notice->procedure?->buyer;

            return $tenders->map(fn($tender) => array_map($this->sanitize(...), [
                $data->notice->notice_id,
                $data->notice->title,
                $buyer?->name,
                $buyer?->cin,
                $item->lot->lot_reference,
                $item->lot->title,
                $item->lot->estimated_value,
                $item->lot->estimated_currency,
                $item->result?->awardOutcome?->name ?? $item->result?->award_outcome,
                $tender?->rank,
                $tender?->organizations->pluck('name')->join(', '),
                $tender?->tender_value,
                $tender?->tender_currency,
                $tender === null ? null : ($tender->is_winner ? 'áno' : 'nie'),
                $item->suppliers->map(fn($s) => $s->organization?->name)->filter()->join(', '),
                $item->suppliers->map(fn($s) => trim("{$s->winning_amount} {$s->winning_currency}"))->filter()->join(', '),
            ]));
        })->values()->all();
    }

    private function sanitize(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
