@php($fmtDate = fn (string $d) => \Illuminate\Support\Carbon::parse($d)->format('d M Y'))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>AMS Global Group Tickets</title>
    <style>
        @page { margin: 24px 28px 36px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1d150b; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: middle; }
        .muted { color: #6f6253; }
        .head td { padding: 0; }
        .title { font-size: 18px; font-weight: bold; margin: 0; }
        .rule { height: 2px; background: #c8962b; margin: 10px 0 12px; }
        .block { margin-bottom: 12px; page-break-inside: avoid; border: 1px solid #e7dcc6; border-radius: 6px; }
        .block-head td { padding: 6px 10px; background: #fbf7ef; border-bottom: 1px solid #e7dcc6; }
        .block-head img { height: 28px; }
        .sector { font-size: 13px; font-weight: bold; letter-spacing: 1px; }
        .rows th { background: #1d150b; color: #fff; text-align: left; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.6px; padding: 5px 7px; }
        .rows td { padding: 3px 7px; }
        .rows tr.leg-first td { padding-top: 6px; }
        .rows tr.leg-last td { padding-bottom: 6px; border-bottom: 1px solid #efe6d4; }
        .rows tr.group-end:last-child td { border-bottom: 0; }
        .strong { font-weight: bold; }
        .fare { font-size: 12px; font-weight: bold; color: #93661a; white-space: nowrap; }
        .yes { color: #11663a; font-weight: bold; }
        .center { text-align: center; }
        .foot { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 7.5px; color: #8a7d6c; text-align: center; }
    </style>
</head>
<body>
    <div class="foot">AMS Global Travel &amp; Tours · amsglobal.pk · Seats and fares as of {{ $issuedAt }} (PKT), subject to availability</div>

    <table class="head">
        <tr>
            <td>@if ($amsLogo)<img src="{{ $amsLogo }}" style="height: 40px;" alt="AMS Global Travel & Tours">@endif</td>
            <td style="text-align: right;">
                <p class="title">Group Tickets</p>
                <div class="muted">{{ $total }} {{ $total === 1 ? 'group' : 'groups' }} on sale @if ($filtered) (filtered) @endif · {{ $issuedAt }}</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    @forelse ($blocks as $block)
        <div class="block">
            <table class="block-head">
                <tr>
                    <td style="width: 160px;">
                        @if ($block['logo'])
                            <img src="{{ $block['logo'] }}" alt="{{ $block['airline']['name'] }}">
                        @else
                            <span class="strong" style="font-size: 12px;">{{ $block['airline']['name'] }}</span>
                        @endif
                    </td>
                    <td><span class="sector">{{ $block['sector'] }}</span> <span class="muted">· {{ $block['airline']['name'] }}</span></td>
                </tr>
            </table>
            <table class="rows">
                <thead>
                    <tr>
                        <th>Date</th><th>Flight</th><th>Sector</th><th>Departs</th><th>Arrives</th><th>Bag</th><th>Meal</th>
                        <th class="center">Days</th><th class="center">Seats</th><th style="text-align: right;">Fare</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($block['groups'] as $group)
                        @foreach ($group['legs'] as $i => $leg)
                            @php($first = $i === 0)
                            @php($last = $i === count($group['legs']) - 1)
                            <tr class="{{ $first ? 'leg-first' : '' }} {{ $last ? 'leg-last group-end' : '' }}">
                                <td class="strong">{{ $fmtDate($leg['departs_on']) }}</td>
                                <td class="strong">{{ $leg['flight_number'] }}</td>
                                <td>{{ $leg['origin'] }} - {{ $leg['destination'] }}</td>
                                <td>{{ $leg['departs_time'] }}</td>
                                <td>{{ $leg['arrives_time'] }}@if ($leg['arrives_on'] !== $leg['departs_on']) <span class="muted">({{ \Illuminate\Support\Carbon::parse($leg['arrives_on'])->format('d M') }})</span>@endif</td>
                                <td>{{ $leg['baggage'] ? $leg['baggage'].' kg' : '-' }}</td>
                                <td>@if ($leg['meal'])<span class="yes">Yes</span>@else No @endif</td>
                                @if ($first)
                                    <td class="center" rowspan="{{ count($group['legs']) }}">{{ $group['duration_days'] ?: '-' }}</td>
                                    <td class="center strong" rowspan="{{ count($group['legs']) }}">{{ $group['seats_available'] }}</td>
                                    <td rowspan="{{ count($group['legs']) }}" style="text-align: right;">
                                        <span class="fare">PKR {{ number_format($group['adult_fare']) }}</span>
                                        @if ($group['discount'] > 0)<div class="yes" style="font-size: 7.5px;">PKR {{ number_format($group['discount']) }} off per booking</div>@endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">No groups on sale for these filters.</p>
    @endforelse
</body>
</html>
