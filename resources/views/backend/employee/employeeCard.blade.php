<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
@page { margin: 0; }
body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #151922; }
.card { margin: 14px; font-size: 9px; }
.header { background: {{ $card['template']['primary_color'] }}; color: white; padding: 8px; font-size: 13px; font-weight: bold; }
.header img { width: 21px; height: 21px; object-fit: contain; vertical-align: middle; }
.fields { width: 100%; background: {{ $card['template']['secondary_color'] }}; padding: {{ $card['template']['template'] === 'compact' ? 4 : 8 }}px; }
.label { font-size: 8px; text-transform: uppercase; }
.value { overflow-wrap: break-word; }
.photo { max-width: 52px; max-height: 52px; }
.qr { width: 55px; height: 55px; }
.page-break { page-break-before: always; }
</style>
</head>
<body>
@foreach (['front', 'back'] as $side)
    @if ($side === 'front' || $card['back'] !== [] || $qr !== null)
        <section class="card {{ $side === 'back' ? 'page-break' : '' }}">
            <div class="header">
                @if ($card['logo']) <img src="{{ $card['logo'] }}" alt=""> @endif
                {{ $card['template']['organization_name'] }}
            </div>
            <table class="fields">
                @foreach ($card[$side] as $field => $value)
                    @if ($field === 'photo' && $value)
                        <tr><td colspan="2"><img class="photo" src="{{ $value }}" alt=""></td></tr>
                    @elseif ($field !== 'photo' && $value !== null)
                        <tr><td class="label">{{ str_replace('_', ' ', $field) }}</td><td class="value">{{ \Illuminate\Support\Str::limit($value, 60) }}</td></tr>
                    @endif
                @endforeach
                @if ($side === 'back' && $qr)
                    <tr><td colspan="2"><img class="qr" src="{{ $qr }}" alt="Verify employee ID"></td></tr>
                @endif
            </table>
        </section>
    @endif
@endforeach
</body>
</html>
