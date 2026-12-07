@php
$resp = fn ($l) => optional($order->responses->first(fn ($x) => strtolower($x->label) === $l))->value;
$company = $resp('preferred llc name') ?: $order->user->name;
$address = $resp('residential address') ?: $resp('us mailing address (if you already have one)') ?: $order->user->country;
$rows = [];
foreach ($order->items as $it) {
    $qty = max(1, (int) $it->qty);
    $rows[] = [$it->title_snapshot.($qty > 1 ? ' × '.$qty : '').' (service fee)', (float) $it->price_snapshot * $qty];
    foreach ($it->addons ?? [] as $a) {
        $rows[] = [$a['title'] ?? 'Add-on', (float) ($a['price'] ?? 0) * $qty];
    }
    if ($it->state_fee_paid_at && (float) $it->state_fee > 0) {
        $rows[] = [($it->state ?: 'State').' state filing fee', (float) $it->state_fee];
    }
}
$disc = (float) $order->discount;
$total = array_sum(array_column($rows, 1)) - $disc;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt {{ $order->order_no }} — {{ config('app.name') }}</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#fafafa;color:#222;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;font-size:15px}
.wrap{max-width:820px;margin:0 auto;padding:56px 24px 80px}
.back{color:#b8203f;text-decoration:none;font-size:15px;display:inline-flex;align-items:center;gap:8px}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-top:34px}
h1{margin:0;font-size:32px;font-weight:700}
.logo{max-height:46px;max-width:200px}.brand{font-size:26px;font-weight:800;color:#b8203f}
.right{text-align:right;color:#6b6b6b;line-height:1.6;margin-top:18px}
.meta{display:flex;justify-content:space-between;gap:20px;margin-top:38px;line-height:1.7}
.meta b{color:#222}.meta .muted{color:#6b6b6b}
table{width:100%;border-collapse:collapse;margin-top:44px}
th{text-align:left;font-size:13px;letter-spacing:.02em;text-transform:uppercase;padding:0 0 12px;border-bottom:3px solid #dcdcdc}
th:last-child,td:last-child{text-align:right}
td{padding:16px 0;color:#6b6b6b;border-bottom:1px solid #e4e4e4}
.total{text-align:right;margin-top:26px;font-size:16px;color:#6b6b6b}.total b{color:#222;margin-left:8px}
.actions{text-align:right;margin-top:30px}
button{background:#b8203f;color:#fff;border:0;border-radius:10px;padding:13px 22px;font-size:16px;cursor:pointer}
button:hover{background:#9c1a35}
@media print{body{background:#fff}.back,.actions{display:none}.wrap{padding:0}}
</style>
</head>
<body>
<div class="wrap">
  <a class="back" href="{{ route('orders.index') }}">&larr; Back to Order History</a>
  <div class="top">
    <h1>Receipt</h1>
    <div><img class="logo" src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" onerror="this.style.display='none';this.nextElementSibling.style.display='block'"><div class="brand" style="display:none">{{ config('app.name') }}</div></div>
  </div>
  <div class="right">{{ config('llc.support_email') }}<br>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</div>
  <div class="meta">
    <div><b>{{ $company }}</b>@if($address)<div class="muted" style="margin-top:8px;white-space:pre-line">{{ $address }}</div>@endif</div>
    <div style="text-align:right"><div><b>Invoice Date:</b> <span class="muted">{{ $order->created_at->format('m/d/Y') }}</span></div><div><b>Order Number:</b> <span class="muted">{{ $order->order_no }}</span></div></div>
  </div>
  <table>
    <thead><tr><th>Package items</th><th>Total price</th></tr></thead>
    <tbody>
      @foreach($rows as [$label, $amt])<tr><td>{{ $label }}</td><td>{{ money($amt) }}</td></tr>@endforeach
      @if($disc > 0)<tr><td>Coupon{{ $order->coupon_code ? ' '.$order->coupon_code : '' }}</td><td>&minus;{{ money($disc) }}</td></tr>@endif
    </tbody>
  </table>
  <div class="total">Total: <b>{{ money($total) }}</b></div>
  <div class="actions"><button onclick="window.print()">Print Receipt</button></div>
</div>
</body>
</html>
