@if ($matches->isEmpty())
    <div class="empty">
        <h3>No stored collisions</h3>
        <p>This title has not been compared against the archive yet, or nothing came close enough to record.</p>
    </div>
@else
    <div>
        @foreach ($matches as $match)
            <article class="chart-row chart-row--stacked">
                <div class="chart-row__label">
                    <span class="badge {{ $match->isBlocking() ? 'danger' : ($match->isWarning() ? 'warn' : 'success') }}">
                        {{ number_format($match->score * 100, 0) }}%
                    </span>
                </div>
                @if ($match->matchedProposal?->title)
                    <div class="chart-row__title">{{ $match->matchedProposal->title }}</div>
                @endif
                <div class="chart-row__caption">{{ $match->algorithm->label() }}
                    @if ($match->matchedProposal?->created_at)
                        · {{ $match->matchedProposal->created_at->format('Y') }}
                    @endif
                    @if ($match->isBlocking())
                        · blocks submission
                    @elseif ($match->isWarning())
                        · requires justification
                    @endif
                </div>
                <div class="chart-row__track">
                    <div
                        class="chart-row__bar {{ $match->isBlocking() ? 'chart-row__bar--danger' : ($match->isWarning() ? 'chart-row__bar--warning' : 'chart-row__bar--success') }}"
                        style="width: {{ $match->score * 100 }}%"
                        role="progressbar"
                        aria-valuenow="{{ min(100, (int) ($match->score * 100)) }}"
                        aria-valuemax="100"
                        aria-label="{{ $match->matchedProposal?->title ?? 'Proposal removed' }}: {{ number_format($match->score * 100, 0) }}% similar"
                    ></div>
                </div>
            </article>
        @endforeach
    </div>
@endif
