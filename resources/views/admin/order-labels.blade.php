<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Address labels ({{ $orders->count() }})</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;font:14px/1.45 Arial,Helvetica,sans-serif;color:#111;background:#eee}
  .bar{position:sticky;top:0;background:#2f3b1f;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center}
  .bar button{font:600 14px Arial;padding:8px 16px;border:0;border-radius:4px;background:#c9a23f;color:#1f2814;cursor:pointer}
  .sheet{display:grid;grid-template-columns:1fr 1fr;gap:10mm;padding:10mm;max-width:210mm;margin:0 auto;background:#fff}
  .label{border:1.5px dashed #333;padding:6mm;break-inside:avoid;page-break-inside:avoid;min-height:60mm}
  .label h4{margin:0 0 2mm;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#555}
  .to{font-size:15px}
  .to strong{font-size:17px;display:block;margin-bottom:1mm}
  .meta{margin-top:3mm;padding-top:2mm;border-top:1px solid #ccc;font-size:12px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}
  .from{margin-top:3mm;font-size:11px;color:#444}
  @media print{
    body{background:#fff}
    .bar{display:none}
    .sheet{padding:0;max-width:none;gap:8mm}
    @page{size:A4;margin:10mm}
  }
</style>
</head>
<body>
<div class="bar">
  <button type="button" onclick="window.print()">Print</button>
  <span>{{ $orders->count() }} label(s) · 2 per row on A4</span>
</div>
@php $sender = \App\Models\AppSetting::get('label_sender_address', ''); @endphp
<div class="sheet">
@foreach ($orders as $o)
  @php
    $s = $o->shipping_json ?? [];
    $qty = $o->items->sum('quantity');
    $edition = $o->items->first()?->bookEdition?->edition_name;
  @endphp
  <div class="label">
    <h4>Deliver to</h4>
    <div class="to">
      <strong>{{ $o->buyer_name }}</strong>
      @foreach (array_filter([$s['line1'] ?? null, $s['line2'] ?? null]) as $line)
        {{ $line }}<br>
      @endforeach
      {{ collect([$s['city'] ?? null, $s['state'] ?? null])->filter()->implode(', ') }}
      @if (!empty($s['pincode'])) — <b>{{ $s['pincode'] }}</b>@endif
      <br>Mobile: <b>{{ $o->buyer_mobile }}</b>
      @if (!empty($s['alternate_mobile'])) / {{ $s['alternate_mobile'] }}@endif
    </div>
    <div class="meta">
      <span>Order: <b>{{ $o->order_ref }}</b></span>
      <span>Qty: {{ $qty ?: 1 }}{{ $edition ? ' · '.$edition : '' }}</span>
      @if (!empty($s['consignment']))<span>AWB: {{ $s['consignment'] }}</span>@endif
    </div>
    @if (filled($sender))<div class="from"><b>From:</b> {!! nl2br(e($sender)) !!}</div>@endif
  </div>
@endforeach
</div>
</body>
</html>
