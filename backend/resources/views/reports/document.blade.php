<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — {{ $subject }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #1e293b; font-size: 9pt; margin: 0; }
        @page { margin: 18mm 14mm 16mm 14mm; }
        header { border-bottom: 2px solid {{ $settings['primary_color'] }}; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { display: block; width: 100%; }
        .brand .logo { float: left; width: 68px; height: 68px; text-align: center; margin-right: 12px; }
        .brand img { max-width: 68px; max-height: 68px; }
        .brand-text { float: left; padding-top: 4px; }
        .school { font-size: 15pt; font-weight: bold; color: #0f172a; letter-spacing: .4px; }
        .subtitle { font-size: 9pt; color: #64748b; margin-top: 2px; }
        .report-photo { float: right; width: 72px; height: 88px; object-fit: cover; border: 1px solid #e2e8f0; border-radius: 6px; margin-left: 12px; }
        .doc-title { clear: both; font-size: 17pt; font-weight: bold; color: {{ $settings['primary_color'] }}; margin: 14px 0 2px; }
        .doc-subject { font-size: 10pt; color: #475569; }
        .meta { width: 100%; border-collapse: collapse; margin-top: 12px; background: #f8fafc; }
        .meta td { padding: 5px 8px; border: 1px solid #e2e8f0; font-size: 8.5pt; }
        .meta td.label { width: 26%; font-weight: bold; color: #475569; background: #f1f5f9; }
        h2 { font-size: 10.5pt; color: #0f172a; margin: 16px 0 6px; border-left: 3px solid {{ $settings['primary_color'] }}; padding-left: 7px; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data th { background: {{ $settings['primary_color'] }}; color: #ffffff; text-align: left; padding: 6px 7px; font-size: 8.5pt; }
        table.data td { padding: 6px 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; word-wrap: break-word; font-size: 8.5pt; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .summary { width: 100%; margin-top: 12px; border-collapse: separate; border-spacing: 5px 0; }
        .summary td { background: #f1f5f9; border-radius: 4px; padding: 7px; text-align: center; font-size: 8pt; }
        .summary .value { font-size: 11pt; font-weight: bold; color: {{ $settings['primary_color'] }}; }
        .empty { color: #64748b; font-style: italic; padding: 10px 0; }
        .footnote { margin-top: 14px; color: #94a3b8; font-size: 7.5pt; }
    </style>
</head>
<body>
@php
    // DomPDF renders numeric quote entities literally, so only escape markup characters.
    $esc = fn ($value) => htmlspecialchars((string) $value, ENT_NOQUOTES, 'UTF-8');
@endphp
<header>
    <div class="brand">
        @if($settings['logo'])
            <div class="logo"><img src="{{ $settings['logo'] }}" alt="Logo"></div>
        @endif
        <div class="school">{!! $esc($settings['school_name']) !!}</div>
        <div class="subtitle">{!! $esc($settings['school_subtitle']) !!} @if($settings['academic_year']) · Année scolaire {!! $esc($settings['academic_year']) !!} @endif</div>
        @if($settings['address'] || $settings['phone'] || $settings['email'])
            <div class="subtitle">{!! $esc(implode(' · ', array_filter([$settings['address'], $settings['phone'], $settings['email']]))) !!}</div>
        @endif
    </div>
    @if($photo)
        <img class="report-photo" src="{{ $photo }}" alt="Portrait de {!! $esc($subject) !!}">
    @endif
    <div class="doc-title">{!! $esc($title) !!}</div>
    <div class="doc-subject">{!! $esc($subject) !!} — édité le {{ $generatedAt }}</div>
    <table class="meta">
        @foreach($meta as $label => $value)
            <tr><td class="label">{!! $esc($label) !!}</td><td>{!! $esc($value) !!}</td></tr>
        @endforeach
    </table>
</header>

@if(count($summary))
    <h2>Répartition par catégorie</h2>
    <table class="summary">
        <tr>
            @foreach($summary as $item)
                <td><div class="value">{!! $esc($item['value']) !!}</div>{!! $esc($item['label']) !!}</td>
            @endforeach
        </tr>
    </table>
@endif

@if(count($roster))
    <h2>Liste des élèves</h2>
    <table class="data">
        <thead><tr><th style="width: 20%;">Numéro</th><th style="width: 60%;">Élève</th><th style="width: 20%;">Observations</th></tr></thead>
        <tbody>
        @foreach($roster as $row)
            <tr>@foreach($row as $cell)<td>{!! $esc($cell) !!}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
@endif

<h2>{{ count($roster) ? 'Observations détaillées' : 'Détail des observations' }}</h2>
@if(count($rows))
    <table class="data">
        <thead>
        <tr>
            @foreach($headers as $index => $header)
                <th style="width: {{ $index === count($headers) - 1 ? 45 : max(10, (int) floor(55 / max(1, count($headers) - 1))) }}%;">{!! $esc($header) !!}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($rows as $row)
            <tr>@foreach($row as $cell)<td>{!! $esc($cell) !!}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
@else
    <p class="empty">Aucune observation à afficher pour cette sélection.</p>
@endif

<div class="footnote">Document généré automatiquement par Cahier des Observations — {!! $esc($settings['school_name']) !!}.</div>
</body>
</html>
