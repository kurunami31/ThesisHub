<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Similarity Report — {{ $term->label() }}</title>
    <style>
        body { font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif; font-size: 10px; margin: 20px; color: #16202b; }
        h1 { font-size: 16px; font-weight: 600; margin: 0 0 4px; color: #04213f; }
        .meta { color: #47535f; font-size: 9px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 9px; }
        th, td { border: 1px solid #c3bcac; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #fbf9f4; font-weight: 600; font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: #47535f; }
        tr:nth-child(even) { background: #f7f5f0; }
        .title-cell { max-width: 160px; overflow-wrap: anywhere; }
        .num { font-variant-numeric: tabular-nums; text-align: right; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 2px; font-size: 7.5px; font-weight: 600; text-transform: uppercase; }
        .badge--danger { background: #f8e7e4; color: #a3342b; }
        .badge--warning { background: #f8eed8; color: #8a5a00; }
        .badge--info { background: #e6f0fa; color: #005fb0; }
    </style>
</head>
<body>
    <h1>Similarity Report</h1>
    <div class="meta">
        Term: {{ $term->label() }}<br>
        Generated: {{ $generatedAt->format('Y-m-d H:i:s') }}<br>
        Matches ≥ 30%: {{ $matches->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="title-cell">Proposal</th>
                <th>Group</th>
                <th class="title-cell">Matched Proposal</th>
                <th>Matched Group</th>
                <th>Algorithm</th>
                <th class="num">Score</th>
                <th>Blocking</th>
                <th>Warning</th>
                <th>Computed</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($matches as $m)
                <tr>
                    <td class="title-cell">{{ $m->proposal?->title ?? '—' }}</td>
                    <td>{{ $m->proposal?->group?->code ?? '—' }}</td>
                    <td class="title-cell">{{ $m->matchedProposal?->title ?? '—' }}</td>
                    <td>{{ $m->matchedProposal?->group?->code ?? '—' }}</td>
                    <td>{{ $m->algorithm->label() }}</td>
                    <td class="num">{{ number_format($m->score * 100, 1) }}%</td>
                    <td>
                        @if ($m->isBlocking())
                            <span class="badge badge--danger">Yes</span>
                        @else
                            <span class="badge badge--info">No</span>
                        @endif
                    </td>
                    <td>
                        @if ($m->isWarning())
                            <span class="badge badge--warning">Yes</span>
                        @else
                            <span class="badge badge--info">No</span>
                        @endif
                    </td>
                    <td>{{ $m->computed_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>