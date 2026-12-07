@php
$lines = [];
$sub = 0.0;
foreach ($order->items as $it) {
    $qty = max(1, (int) $it->qty);
    $addonSum = collect($it->addons ?? [])->sum(fn ($a) => (float) ($a['price'] ?? 0));
    $unit = (float) $it->price_snapshot;
    $feeCounted = $it->state_fee_paid_at ? (float) $it->state_fee : 0.0;
    $line = ($unit + $addonSum) * $qty + $feeCounted;
    $sub += $line;
    $lines[] = ['title' => $it->title_snapshot, 'qty' => $qty, 'unit' => $unit, 'addons' => $it->addons ?? [], 'state' => $it->state, 'state_fee' => $feeCounted, 'line' => $line];
}
$disc = (float) $order->discount;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ ($receipt ?? false) ? 'Receipt' : 'Invoice' }} {{ $order->order_no }} — {{ config('app.name') }}</title>
<style>
  @page{size:A4;margin:12mm}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#0f172a;margin:0;background:#eef0f5;font-size:13px}
  .bar{position:sticky;top:0;display:flex;gap:10px;align-items:center;justify-content:space-between;padding:10px 16px;background:#1e293b;color:#fff;z-index:5}
  .bar button,.bar a{background:#f0782c;color:#fff;border:0;border-radius:8px;padding:9px 16px;font-weight:600;font-size:13px;text-decoration:none;cursor:pointer}
  .bar a{background:#475569}.bar span{font-size:12px;opacity:.8}
  .sheet{max-width:820px;margin:16px auto;background:#fff;padding:30px;border-radius:12px}
  .head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 22px;border-radius:14px;color:#fff;background:linear-gradient(120deg,#6d2689,#9b3dbd 55%,#e63e66);-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .head img{height:34px}.head b{font-size:22px;letter-spacing:.14em}
  .meta{display:flex;flex-wrap:wrap;justify-content:space-between;gap:20px;margin:24px 0}
  .meta h4{margin:0 0 6px;font-size:10px;letter-spacing:.12em;text-transform:uppercase;color:#94a3b8}
  .meta p{margin:2px 0;line-height:1.5}
  .pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#dcfce7;color:#15803d;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  table{width:100%;border-collapse:collapse}
  th{background:#f1f5f9;text-align:left;font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#475569;padding:9px 10px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  td{padding:11px 10px;border-bottom:1px solid #e8ecf3;vertical-align:top}
  .r{text-align:right;white-space:nowrap}.small{color:#64748b;font-size:11.5px}
  .tot{margin:18px 0 0 auto;width:300px}
  .tot div{display:flex;justify-content:space-between;padding:6px 0;color:#475569}
  .tot .grand{border-top:2px solid #0f172a;margin-top:6px;padding-top:10px;font-size:17px;font-weight:800;color:#0f172a}
  .foot{margin-top:34px;padding-top:14px;border-top:1px solid #e8ecf3;text-align:center;color:#94a3b8;font-size:11px}
  @media print{body{background:#fff}.bar{display:none}.sheet{margin:0;padding:0;max-width:none;border-radius:0}}
</style>
</head>
<body>
<div class="bar"><span>Press <b>Download PDF</b>, then choose <b>Save as PDF</b></span><div style="display:flex;gap:8px"><a href="javascript:window.close()">Close</a><button onclick="window.print()">Download PDF</button></div></div>
<div class="sheet">
  <div class="head"><img src="{{ config('app.logo') }}" alt="" style="max-height:44px" onerror="this.style.display='none'"><b>{{ ($receipt ?? false) ? 'RECEIPT' : 'INVOICE' }}</b></div>
  <div class="meta">
    <div><h4>Billed to</h4><p><b>{{ $order->user->name }}</b></p><p>{{ $order->user->email }}</p>@if($order->user->phone)<p>{{ $order->user->phone }}</p>@endif @if($order->user->country)<p>{{ $order->user->country }}</p>@endif</div>
    <div><h4>Invoice</h4><p><b>INV-{{ $order->order_no }}</b></p><p>Order {{ $order->order_no }}</p><p>Date: {{ $order->created_at->format('M d, Y') }}</p></div>
    <div><h4>Payment</h4><p>{{ $order->paidViaLabel() }}</p>@if($order->payment_ref)<p class="small">Ref: {{ $order->payment_ref }}</p>@endif<p><span class="pill">{{ $order->status === 'refunded' ? 'REFUNDED' : ($order->status === 'cancelled' ? 'CANCELLED' : 'PAID') }}</span></p><p class="small">Order status: {{ $order->statusLabel() }}</p></div>
  </div>
  <table>
    <thead><tr><th>Item</th><th class="r">Unit price</th><th class="r">Qty</th><th class="r">Amount</th></tr></thead>
    <tbody>
    @foreach($lines as $l)
      <tr>
        <td><b>{{ $l['title'] }}</b>
            @foreach($l['addons'] as $a)<div class="small">+ {{ $a['title'] }} ({{ money($a['price']) }})</div>@endforeach
            @if($l['state'])<div class="small">State: {{ $l['state'] }}@if($l['state_fee'] > 0) · state fee {{ money($l['state_fee']) }}@endif</div>@endif</td>
        <td class="r">{{ money($l['unit']) }}</td><td class="r">{{ $l['qty'] }}</td><td class="r"><b>{{ money($l['line']) }}</b></td>
      </tr>
    @endforeach
    </tbody>
  </table>
  <div class="tot">
    <div><span>Subtotal</span><span>{{ money($sub) }}</span></div>
    @if($disc > 0)<div><span>Coupon @if($order->coupon_code)({{ $order->coupon_code }})@endif</span><span>&minus;{{ money($disc) }}</span></div>@endif
    <div class="grand"><span>Total</span><span>{{ money($order->total) }}</span></div>
  </div>
  <div class="foot">Thank you for your business · {{ config('app.name') }} · This invoice was generated on {{ now()->format('M d, Y H:i') }}</div>
</div>
</body>
</html>
