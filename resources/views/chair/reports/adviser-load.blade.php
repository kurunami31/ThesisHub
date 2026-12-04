<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Adviser Load Report — {{ $term->label() }}</title>
    <style>
        body { font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif; font-size: 11px; margin: 24px; color: #16202b; }
        h1 { font-size: 18px; font-weight: 600; margin: 0 0 4px; color: #04213f; }
        .meta { color: #47535f; font-size: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { border: 1px solid #c3bcac; padding: 6px 8px; text-align: left; }
        th { background: #fbf9f4; font-weight: 600; font-size: 9px; text-transform: uppercase; letter-spacing: 0.08em; color: #47535f; }
        tr:nth-child(even) { background: #f7f5f0; }
        .num { font-variant-numeric: tabular-nums; text-align: right; }
        .full { background: #f8e7e4; color: #a3342b; font-weight: 600; }
    </style>
</head>
<body>
    <h1>Adviser Load Report</h1>
    <div class="meta">
        Term: {{ $term->label() }}<br>
        Generated: {{ $generatedAt->format('Y-m-d H:i:s') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Adviser</th>
                <th>Department</th>
                <th class="num">Max Advisees</th>
                <th class="num">Active Groups</th>
                <th class="num">Slots Remaining</th>
                <th class="num">Utilisation %</th>
                <th>At Capacity</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($load as $row)
                @php($pct = min(100, (float) $row->utilisation_pct))
                <tr class="{{ (int) $row->slots_remaining <= 0 ? 'full' : '' }}">
                    <td>{{ $row->adviser_name }}</td>
                    <td>{{ $row->department_code }}</td>
                    <td class="num">{{ (int) $row->max_advisees }}</td>
                    <td class="num">{{ (int) $row->active_groups }}</td>
                    <td class="num">{{ (int) $row->slots_remaining }}</td>
                    <td class="num">{{ number_format($pct, 1) }}%</td>
                    <td>{{ (int) $row->slots_remaining <= 0 ? 'Yes' : 'No' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>