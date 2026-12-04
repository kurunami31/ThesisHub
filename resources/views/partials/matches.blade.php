@if ($matches->isEmpty())
    <div class="empty">
        <h3>No stored collisions</h3>
        <p>This title has not been compared against the archive yet, or nothing came close enough to record.</p>
    </div>
@else
    <div>
        @foreach ($matches as $match)
            <div class="match">
                <div class="match__score {{ $match->isBlocking() ? '' : ($match->isWarning() ? 'match__score--warn' : 'match__score--clear') }}">
                    {{ number_format($match->score * 100, 0) }}%
                </div>
                <div>
                    <div class="match__title">{{ $match->matchedProposal?->title ?? 'Proposal removed' }}</div>
                    <div class="match__meta">
                        {{ $match->algorithm->label() }}
                        @if ($match->matchedProposal?->created_at)
                            · {{ $match->matchedProposal->created_at->format('Y') }}
                        @endif
                        @if ($match->isBlocking())
                            · blocks submission
                        @elseif ($match->isWarning())
                            · requires justification
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
