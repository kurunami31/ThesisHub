@extends('layouts.landing')

@section('title', 'Capstone title vetting')

@section('content')
    <section class="hero">
        <div class="hero__inner">
            <div class="hero__copy">
                <span class="hero__eyebrow">
                    {{ $term?->label() ?? 'Capstone management' }} · College of Computer Studies
                </span>

                <h1>A title should survive the comparison <em>before</em> it reaches a panel.</h1>

                <p class="hero__lede">
                    ThesisHub checks every capstone proposal against the department archive,
                    balances who advises which group, and keeps each decision attached to the
                    person who made it.
                </p>

                <div class="hero__actions">
                    @auth
                        <a class="btn" href="{{ route('dashboard') }}">
                            Open dashboard
                            <x-icon name="arrow-right" :size="15" />
                        </a>
                    @else
                        <a class="btn" href="{{ route('login') }}">
                            Sign in to ThesisHub
                            <x-icon name="arrow-right" :size="15" />
                        </a>
                    @endauth
                    <a class="btn btn--ghost" href="#workflow">See how it works</a>
                </div>

                <p class="hero__note">
                    Student, adviser, chair and administrator accounts are issued by the department.
                </p>
            </div>

            <div class="hero__visual" data-reveal>
                <div class="screen">
                    <div class="screen__top">
                        <span class="screen__dots" aria-hidden="true"><span></span><span></span><span></span></span>
                        <span class="screen__top-name">Archive check</span>
                        <span class="screen__live">Live</span>
                    </div>

                    <div class="screen__body">
                        <div class="screen__label">Proposed title</div>
                        <div class="screen__field">
                            Barangay Resident Profiling and Certificate Issuance System
                            <span class="screen__cursor" aria-hidden="true"></span>
                        </div>

                        <div class="screen__result">
                            <div class="screen__ring" style="--score: 82;" aria-hidden="true">82%</div>
                            <div>
                                <div class="screen__status">Blocked before review</div>
                                <div class="screen__meta">Too close to 3 archived titles · threshold 70%</div>
                            </div>
                        </div>

                        <div class="screen__bars" aria-hidden="true">
                            <div class="screen__bar-row">
                                <span class="screen__bar-label">Resident Profiling and Certificate System</span>
                                <span class="screen__bar"><span class="screen__bar-fill screen__bar-fill--danger" style="width: 82%;"></span></span>
                                <span class="screen__bar-score">82%</span>
                            </div>
                            <div class="screen__bar-row">
                                <span class="screen__bar-label">Barangay Certificate Issuance and Records</span>
                                <span class="screen__bar"><span class="screen__bar-fill" style="width: 64%;"></span></span>
                                <span class="screen__bar-score">64%</span>
                            </div>
                            <div class="screen__bar-row">
                                <span class="screen__bar-label">Community Resident Information System</span>
                                <span class="screen__bar"><span class="screen__bar-fill screen__bar-fill--clear" style="width: 21%;"></span></span>
                                <span class="screen__bar-score">21%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="screen__float screen__float--top">
                    <span class="screen__float-icon"><x-icon name="check" :size="13" /></span>
                    Adviser load balanced
                </div>
                <div class="screen__float screen__float--bottom">
                    <span class="screen__float-icon screen__float-icon--info"><x-icon name="layers" :size="13" /></span>
                    3 similarity measures
                </div>
            </div>
        </div>
    </section>

    <section class="stat-strip" aria-label="System figures">
        <div class="stat-strip__inner">
            <div class="stat-strip__item">
                <div class="stat-strip__value">{{ $stats['archive'] }}</div>
                <div class="stat-strip__label">Approved titles stored for comparison, across past and current terms.</div>
            </div>
            <div class="stat-strip__item">
                <div class="stat-strip__value">{{ $stats['faculty'] }}</div>
                <div class="stat-strip__label">Faculty profiles with a declared capacity and tagged specializations.</div>
            </div>
            <div class="stat-strip__item">
                <div class="stat-strip__value">{{ $stats['algorithms'] }}</div>
                <div class="stat-strip__label">Similarity measures run on every submission, selected at runtime.</div>
            </div>
        </div>
    </section>

    <section class="section" id="system">
        <div class="section__head" data-reveal>
            <span class="eyebrow">The system</span>
            <h2>Three department problems, handled in one place.</h2>
            <p>
                Duplicate titles, uneven supervision and decisions nobody can reconstruct are
                process problems. ThesisHub makes each one a rule the software enforces rather
                than a habit the department hopes for.
            </p>
        </div>

        <div class="feature-grid">
            <article class="feature-card" data-reveal style="--reveal-delay: 0ms">
                <div class="feature-card__icon"><x-icon name="search" :size="20" /></div>
                <h3>Duplicate detection before review</h3>
                <p>
                    A title is compared with the archive at the moment it is submitted, not after
                    a panel notices. Above the block threshold the submission is refused, and the
                    score is stored so the refusal can be explained.
                </p>
                <div class="feature-card__meta">block ≥ 70% · warn ≥ 45%</div>
            </article>

            <article class="feature-card" data-reveal style="--reveal-delay: 90ms">
                <div class="feature-card__icon"><x-icon name="users" :size="20" /></div>
                <h3>Adviser load that cannot be exceeded</h3>
                <p>
                    The chair assigns groups against declared capacity and specialization. An
                    adviser at their limit cannot receive another group, and a database trigger
                    enforces the same limit if the screen is bypassed.
                </p>
                <div class="feature-card__meta">PHP guard + MySQL trigger</div>
            </article>

            <article class="feature-card" data-reveal style="--reveal-delay: 180ms">
                <div class="feature-card__icon"><x-icon name="document" :size="20" /></div>
                <h3>Decisions that stay attributable</h3>
                <p>
                    Every transition is validated, timestamped and written to an append-only audit
                    log with the actor and the values before and after. Reconstructing a decision
                    is reading, not guessing.
                </p>
                <div class="feature-card__meta">state machine · append-only audit</div>
            </article>
        </div>
    </section>

    <section class="section" id="workflow">
        <div class="section__head" data-reveal>
            <span class="eyebrow">Workflow</span>
            <h2>From a rough title to a defensible decision.</h2>
            <p>
                Four states a group can understand, and two roles that cannot stand in for each
                other. An adviser reviews; the chair decides.
            </p>
        </div>

        <div class="steps">
            <div class="step" data-reveal style="--reveal-delay: 0ms">
                <div class="step__number">01</div>
                <h3>Draft</h3>
                <p>The group writes a title and abstract and picks a track. A live preview warns about overlap while they type.</p>
            </div>
            <div class="step" data-reveal style="--reveal-delay: 70ms">
                <div class="step__number">02</div>
                <h3>Check</h3>
                <p>On submit the archive comparison runs again on the server. A close match stops the submission.</p>
            </div>
            <div class="step" data-reveal style="--reveal-delay: 140ms">
                <div class="step__number">03</div>
                <h3>Review</h3>
                <p>The adviser or chair opens the proposal for review. The text is locked so evidence cannot change mid-decision.</p>
            </div>
            <div class="step" data-reveal style="--reveal-delay: 210ms">
                <div class="step__number">04</div>
                <h3>Decide</h3>
                <p>The chair approves, rejects or returns for revision. A reason is required for anything but approval.</p>
            </div>
        </div>
    </section>

    <section class="section" id="algorithms">
        <div class="section__head" data-reveal>
            <span class="eyebrow">Screening</span>
            <h2>Three ways of asking “have we seen this before?”</h2>
            <p>
                One measure is easy to game. Three measures with different blind spots are harder,
                and the department can switch between them without changing the code that calls them.
            </p>
        </div>

        <div class="algo-list">
            <div class="algo-row" data-reveal>
                <div class="algo-row__index">01</div>
                <div>
                    <h3>Word overlap (Jaccard)</h3>
                    <div class="algo-row__why">intersection ÷ union of distinct terms</div>
                </div>
                <p>
                    The share of distinct words two titles have in common. Stopwords are stripped
                    first, so “system” and “application” do not inflate the score.
                </p>
            </div>
            <div class="algo-row" data-reveal style="--reveal-delay: 80ms">
                <div class="algo-row__index">02</div>
                <div>
                    <h3>Character similarity (trigram)</h3>
                    <div class="algo-row__why">shared three-letter fragments</div>
                </div>
                <p>
                    Compares character fragments rather than words, so “profiling” and “profile”,
                    or a respelled place name, still register as overlap.
                </p>
            </div>
            <div class="algo-row" data-reveal style="--reveal-delay: 160ms">
                <div class="algo-row__index">03</div>
                <div>
                    <h3>Weighted keyword overlap</h3>
                    <div class="algo-row__why">term frequency counts, not just presence</div>
                </div>
                <p>
                    A word repeated in both titles counts for more. Two titles that keep returning
                    to the same subject score higher than two sharing a generic tail.
                </p>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="cta__panel" data-reveal>
            <div>
                <h2>Put the next title through the archive before the panel does.</h2>
                <p>
                    Students draft and submit, advisers review their own groups, the chair keeps
                    the term in view, and the administrator keeps the platform healthy.
                </p>
            </div>
            <div class="spacer"></div>
            <div class="hero__actions">
                @auth
                    <a class="btn btn--light" href="{{ route('dashboard') }}">
                        Open dashboard
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                @else
                    <a class="btn btn--light" href="{{ route('login') }}">
                        Sign in
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                @endauth
            </div>
        </div>
    </section>
@endsection
