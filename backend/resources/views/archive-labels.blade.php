<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
@page{size:A4 landscape;margin:8mm}body{font-family:"DejaVu Sans",sans-serif;margin:0;color:#111}table.sheet{width:{{ $columns * ($width + 3.4) + 3 }}mm;border-collapse:separate;border-spacing:3mm;table-layout:fixed}td.label{border:0.2mm dashed #aaa;vertical-align:top;padding:0;width:{{$width}}mm;height:{{$height}}mm;text-align:center}.inside{padding:3mm;overflow:hidden}.heading{font-size:{{$type==='spine'?12:15}}pt;font-weight:bold;margin:0 0 2mm}.period{font-size:13pt;font-weight:bold;margin:0 0 2mm}.range{font-size:12pt;margin:0 0 3mm;word-wrap:break-word}.serial{font-size:{{$type==='spine'?30:28}}pt;font-weight:bold;line-height:1.1;margin:2mm 0}.qr{width:22mm;height:22mm}.office{font-size:7pt;margin-top:1mm}.count{font-size:7pt;margin:1mm 0}.page-break{page-break-after:always}
</style></head><body>
@foreach(array_chunk($labels,$perPage) as $page)
<table class="sheet"><tbody>
@foreach(array_chunk($page,$columns) as $row)<tr>
@foreach($row as $label)@php($b=$label['bundle'])<td class="label"><div class="inside">
<p class="heading">{{$b->kind==='notaris'?'MINUTA AKTA':'WARKAH PPAT'}}</p>
@if($type!=='spine')<p class="period">{{\Carbon\Carbon::parse($b->period.'-01')->locale('id')->translatedFormat('F Y')}}</p><p class="range">No. {{$b->range}}</p>@endif
@if($type!=='content')<p class="serial">{{$b->number}}</p><p class="count">NOMOR PUNGGUNG {{$b->kind==='notaris'?'NOTARIS':'PPAT'}}</p>@endif
<p class="count">{{$b->count}} akta · {{$b->kind==='notaris'?'M':'W'}}-{{$b->number}}</p>
<img class="qr" src="{{$label['qr']}}" alt="QR bundel">
<p class="office">{{$office}}<br>{{$b->kind==='notaris'?'Notaris':'PPAT'}} {{$city}}</p>
</div></td>@endforeach
</tr>@endforeach
</tbody></table>@if(!$loop->last)<div class="page-break"></div>@endif
@endforeach
</body></html>
