<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Proposal Summary Report — {{ $term->label() }}</title>
    <style>
        body { font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif; font-size: 9px; margin: 18px; color: #16202b; }
        h1 { font-size: 16px; font-weight: 600; margin: 0 0 4px; color: #04213f; }
        .meta { color: #47535f; font-size: 9px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 8px; }
        th, td { border: 1px solid #c3bcac; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #fbf9f4; font-weight: 600; font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.08em; color: #47535f; }
        tr:nth-child(even) { background: #f7f5f0; }
        .title-cell { max-width: 180px; overflow-wrap: anywhere; }
        .num { font-variant-numeric: tabular-nums; text-align: right; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 2px; font-size: 7px; font-weight: 600; text-transform: uppercase; }
        .badge--info { background: #e6f0fa; color: #005fb0; }
        .badge--warning { background: #f8eed8; color: #8a5a00; }
        .badge--success { background: #e7f2ec; color: #1f6f4a; }
        .badge--danger { background: #f8e7e4; color: #a3342b; }
        .badge--neutral { background: #eeece6; color: #5b6672; }
    </style>
</head>
<body>
    <h1>Proposal Summary Report</h1>
    <div class="meta">
        Term: {{ $term->label() }}<br>
        Generated: {{ $generatedAt->format('Y-m-d H:i:s') }}<br>
        Total proposals: {{ $proposals->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="title-cell">Title</th>
                <th>Group</th>
                <th>Program</th>
                <th>Track</th>
                <th>Status</th>
                <th class="num">Ver</th>
                <th class="num">Similarity</th>
                <th>Submitted</th>
                <th>Decided</th>
                <th>Decided By</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($proposals as $p)
                <tr>
                    <td class="title-cell">{{ $p->title }}</td>
                    <td>{{ $p->group?->code ?? '—' }}</td>
                    <td>{{ $p->group?->program?->code ?? '—' }}</td>
                    <td>{{ $p->specialization?->name ?? '—' }}</td>
                    <td>
                        <span class="badge badge--{{ $p->status->tone() }}">
                            {{ $p->status->label() }}
                        </span>
                    </td>
                    <td class="num">{{ $p->version }}</td>
                    <td class="num">
                        @if ($p->similarity_score !== null)
                            {{ number_format($p->similarity_score * 100, 1) }}%
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $p->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $p->decided_at?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $p->decidedBy?->name ?? '—' }}</td>
                    <td>{{ Str::limit($p->decision_notes ?? '', 80) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>