<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relatório — {{ $simulation->title }}</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: DejaVu Sans, Arial, sans-serif;
    font-size: 10px;
    color: #1a1a1a;
    background: #fff;
  }
  h1 {
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 4px;
  }
  .meta {
    font-size: 9px;
    color: #555;
    margin-bottom: 16px;
  }
  .meta span { margin-right: 12px; }
  .total-box {
    background: #f5f5f5;
    border: 1px solid #ddd;
    padding: 8px 12px;
    margin-bottom: 20px;
    border-radius: 3px;
  }
  .total-box .label { font-size: 9px; color: #666; }
  .total-box .value { font-size: 14px; font-weight: bold; }
  .total-box .pct { color: #333; }
  h2 {
    font-size: 11px;
    font-weight: bold;
    background: #2563eb;
    color: #fff;
    padding: 5px 8px;
    margin-bottom: 0;
    border-radius: 2px 2px 0 0;
  }
  .module-summary {
    font-size: 9px;
    color: #444;
    padding: 3px 8px;
    background: #eff6ff;
    border-left: 1px solid #2563eb;
    border-right: 1px solid #2563eb;
    margin-bottom: 0;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 18px;
  }
  thead th {
    background: #e5e7eb;
    font-size: 9px;
    font-weight: bold;
    text-align: left;
    padding: 4px 6px;
    border-bottom: 1px solid #d1d5db;
  }
  thead th.num { text-align: right; }
  tbody tr:nth-child(even) { background: #f9fafb; }
  tbody tr:nth-child(odd) { background: #fff; }
  td {
    font-size: 9px;
    padding: 3px 6px;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: top;
  }
  td.num { text-align: right; }
  td.type-badge { white-space: nowrap; }
  .badge {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 10px;
    font-size: 8px;
    font-weight: bold;
  }
  .badge-m { background: #dbeafe; color: #1d4ed8; }
  .badge-j { background: #fef9c3; color: #a16207; }
  .pct-cell { white-space: nowrap; }
  .pct-high { color: #15803d; font-weight: bold; }
  .pct-mid  { color: #b45309; font-weight: bold; }
  .pct-low  { color: #dc2626; font-weight: bold; }
  .footer {
    font-size: 8px;
    color: #9ca3af;
    text-align: center;
    margin-top: 8px;
    border-top: 1px solid #e5e7eb;
    padding-top: 6px;
  }
</style>
</head>
<body>

<h1>Relatório de Simulado</h1>
<div class="meta">
  <span><strong>Título:</strong> {{ $simulation->title }}</span>
  <span><strong>Data:</strong> {{ $simulation->simulated_at->format('d/m/Y') }}</span>
  @if($simulation->notes)
    <span><strong>Obs:</strong> {{ $simulation->notes }}</span>
  @endif
</div>

<div class="total-box">
  <div class="label">Pontuação Total</div>
  <div class="value">
    {{ $total['score'] }} / {{ $total['max'] }}
    <span class="pct">&nbsp;({{ $total['percentage'] }}%)</span>
  </div>
</div>

@foreach($modules as $module)
<h2>{{ $module['name'] }}</h2>
<div class="module-summary">
  Módulo: {{ $module['score'] }} / {{ $module['max'] }} pts ({{ $module['percentage'] }}%)
</div>
<table>
  <thead>
    <tr>
      <th style="width:28%">Aspecto</th>
      <th style="width:32%">Sub-item</th>
      <th style="width:9%">Tipo</th>
      <th class="num" style="width:10%">Máximo</th>
      <th class="num" style="width:10%">Obtido</th>
      <th class="num" style="width:11%">%</th>
    </tr>
  </thead>
  <tbody>
    @foreach($module['rows'] as $row)
    @php
      $pctClass = $row['percentage'] >= 90 ? 'pct-high' : ($row['percentage'] >= 70 ? 'pct-mid' : 'pct-low');
    @endphp
    <tr>
      <td>{{ $row['aspect'] }}</td>
      <td>{{ $row['sub_item'] }}</td>
      <td class="type-badge">
        <span class="badge {{ $row['type'] === 'Medido' ? 'badge-m' : 'badge-j' }}">{{ $row['type'] }}</span>
      </td>
      <td class="num">{{ number_format($row['max'], 2, ',', '.') }}</td>
      <td class="num">{{ number_format($row['obtained'], 2, ',', '.') }}</td>
      <td class="num pct-cell {{ $row['max'] > 0 ? $pctClass : '' }}">{{ $row['max'] > 0 ? $row['percentage'] . '%' : '—' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endforeach

<div class="footer">
  Gerado em {{ now()->format('d/m/Y H:i') }} &middot; Competitor Analyzer
</div>

</body>
</html>
