@php
    $notice = $data->notice;
    $procedure = $notice->procedure;
    $buyer = $procedure?->buyer;
    $money = fn ($value, $currency) => $value === null ? '—' : number_format((float) $value, 2, ',', ' ').' '.$currency;
@endphp
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="utf-8">
    <title>{{ $notice->title }}</title>
    <style>
        {!! file_get_contents(resource_path('css/pdf/tokens.css')) !!}
        {!! file_get_contents(resource_path('css/pdf/notice.css')) !!}
    </style>
</head>
<body>
<footer>
    Vygenerované {{ now('Europe/Bratislava')->format('d.m.Y H:i') }} · Strana <span class="page"></span>
</footer>

<div class="eyebrow">
    {{ $notice->noticeType?->name ?? $notice->notice_type }} · {{ $notice->notice_id }} · verzia {{ $notice->notice_version }}
    @unless($notice->is_latest) · nie je najnovšia verzia @endunless
</div>
<h1>{{ $notice->title ?? $procedure?->title ?? 'Oznámenie bez názvu' }}</h1>

<table class="facts">
    <tr><th>Obstarávateľ</th><td>{{ $buyer?->name ?? '—' }}</td></tr>
    <tr><th>IČO</th><td>{{ $buyer?->cin ?? '—' }}</td></tr>
    <tr><th>Dátum zverejnenia</th><td>{{ $notice->published_at?->format('d.m.Y') ?? '—' }}</td></tr>
    <tr><th>Druh postupu</th><td>{{ $procedure?->procedureType?->name ?? $procedure?->procedure_type ?? '—' }}</td></tr>
    <tr><th>Druh zákazky</th><td>{{ $procedure?->contractNature?->name ?? $procedure?->contract_type ?? '—' }}</td></tr>
    <tr><th>Hlavný CPV kód</th><td>{{ $procedure?->main_cpv ?? '—' }} {{ $procedure?->cpvCode?->name }}</td></tr>
    <tr><th>Predpokladaná hodnota</th><td>{{ $money($procedure?->estimated_value, $procedure?->currency) }}</td></tr>
</table>

@if($procedure?->description)
    <h2>Opis</h2>
    <p>{{ $procedure->description }}</p>
@endif

@if($data->lots->isNotEmpty())
    <h2>Časti zákazky</h2>
@endif

@foreach($data->lots as $item)
    <h3>{{ $item->lot->lot_reference }} — {{ $item->lot->title ?? 'Bez názvu' }}</h3>
    <table class="facts">
        <tr><th>Predpokladaná hodnota</th><td>{{ $money($item->lot->estimated_value, $item->lot->estimated_currency) }}</td></tr>
        @if($item->result)
            <tr><th>Výsledok</th><td>{{ $item->result->awardOutcome?->name ?? $item->result->award_outcome ?? '—' }}</td></tr>
        @endif
        @foreach($item->suppliers as $supplier)
            <tr><th>Dodávateľ</th><td>{{ $supplier->organization?->name }} · {{ $money($supplier->winning_amount, $supplier->winning_currency) }}</td></tr>
        @endforeach
    </table>

    @if($item->tenders->isNotEmpty())
        <table class="data">
            <thead><tr><th>Poradie</th><th>Uchádzač</th><th class="num">Ponuka</th></tr></thead>
            <tbody>
            @foreach($item->tenders as $tender)
                <tr>
                    <td>{{ $tender->rank ?? '—' }}</td>
                    <td>
                        {{ $tender->organizations->pluck('name')->join(', ') ?: '—' }}
                        @if($tender->is_winner) <span class="winner">· víťaz</span> @endif
                    </td>
                    <td class="num">{{ $money($tender->tender_value, $tender->tender_currency) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
@endforeach

@if($notice->settledContracts->isNotEmpty())
    <h2>Uzavreté zmluvy</h2>
    <table class="data">
        <thead><tr><th>Číslo</th><th>Názov</th><th>Uzavretá</th></tr></thead>
        <tbody>
        @foreach($notice->settledContracts as $contract)
            <tr>
                <td>{{ $contract->contract_number ?? '—' }}</td>
                <td>{{ $contract->title ?? '—' }}</td>
                <td>{{ $contract->conclusion_date?->format('d.m.Y') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
</body>
</html>
