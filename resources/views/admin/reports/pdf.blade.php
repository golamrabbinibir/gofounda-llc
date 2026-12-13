<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} — {{ config('app.name') }} — {{ $from->format('Y-m-d') }} to {{ $to->format('Y-m-d') }}</title>
<style>
  @page{size:A4;margin:12mm}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#0f172a;margin:0;background:#eef0f5;font-size:12px}
  .bar{position:sticky;top:0;display:flex;gap:10px;align-items:center;justify-content:space-between;padding:10px 16px;background:#1e293b;color:#fff;z-index:5}
  .bar button,.bar a{background:#f0782c;color:#fff;border:0;border-radius:8px;padding:9px 16px;font-weight:600;font-size:13px;text-decoration:none;cursor:pointer}
  .bar a{background:#475569}
  .bar span{font-size:12px;opacity:.8}
  .sheet{max-width:1000px;margin:16px auto;background:#fff;padding:22px;border-radius:12px}
  .head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-radius:12px;color:#fff;background:linear-gradient(120deg,#6d2689,#9b3dbd 55%,#e63e66);-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .head img{height:30px}.head b{font-size:16px}
  h1{font-size:20px;margin:18px 0 2px}.sub{color:#64748b;margin:0 0 14px}
  .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px}
  .stat{border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px}.stat small{display:block;color:#94a3b8;font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:10px}.stat b{font-size:16px}
  table{width:100%;border-collapse:collapse}
  th{background:#f1f5f9;text-align:left;font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:#475569;padding:7px 8px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  td{padding:7px 8px;border-bottom:1px solid #e8ecf3;vertical-align:top;word-break:break-word}
  tr{page-break-inside:avoid}thead{display:table-header-group}
  .r{text-align:right;white-space:nowrap}
  .foot{margin-top:14px;color:#94a3b8;font-size:10px;display:flex;justify-content:space-between}
  .wrap{overflow-x:auto}
  @media print{body{background:#fff}.bar{display:none}.sheet{margin:0;padding:0;max-width:none;border-radius:0}.wrap{overflow:visible}}
</style>
</head>
<body>
<div class="bar"><span>Choose <b>Save as PDF</b> in the print window</span><div style="display:flex;gap:8px"><a href="javascript:history.length>1?history.back():window.close()">Back</a><button onclick="window.print()">Download PDF</button></div></div>
<div class="sheet">
  <div class="head"><img src="https://payysite.com/assets/frontend/media/logo/logo-1765643998.png" alt="" onerror="this.style.display='none'"><b>{{ config('app.name') }}</b></div>
  <h1>{{ $title }}</h1>
  <p class="sub">{{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }} · generated {{ now()->format('M d, Y H:i') }} · {{ count($rows) }} rows</p>
  <div class="stats">@foreach($stats as [$l,$v])<div class="stat"><small>{{ $l }}</small><b>{{ $v }}</b></div>@endforeach</div>
  <div class="wrap"><table>
    <thead><tr>@foreach($head as $i=>$h)<th class="{{ in_array($i,$right) ? 'r' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $row)<tr>@foreach($row as $i=>$c)<td class="{{ in_array($i,$right) ? 'r' : '' }}">{{ $c }}</td>@endforeach</tr>
    @empty<tr><td colspan="{{ count($head) }}" style="text-align:center;padding:30px;color:#94a3b8">No data in this period.</td></tr>@endforelse
    </tbody>
  </table></div>
  <div class="foot"><span>{{ config('app.name') }}</span><span>Confidential — for internal use</span></div>
</div>
</body>
</html>
