@php($user = auth()->user())

<aside class="sidebar" id="sidebar" data-sidebar data-open="false">
    <div class="sidebar__brand">
        <a href="{{ route('dashboard') }}" aria-label="ThesisHub — dashboard">
            <img class="brand-logo brand-logo--light" src="{{ asset('brand/logo.png') }}" alt="ThesisHub" width="188" height="35">
            <img class="brand-logo brand-logo--dark" src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="188" height="35">
            <img class="sidebar__mark" src="{{ asset('brand/mark.png') }}" alt="ThesisHub" width="34" height="35">
        </a>
        <div class="sidebar__term {{ $sidebarTerm ? 'is-active' : '' }}" title="{{ $sidebarTerm?->label() ?? 'No active term' }}">
            {{ $sidebarTerm?->label() ?? 'No active term' }}
        </div>
    </div>

    <button
        type="button"
        class="sidebar__collapse"
        data-sidebar-collapse
        aria-expanded="true"
        aria-label="Collapse navigation"
        title="Collapse navigation"
    >
        <x-icon name="chevron-left" :size="14" />
    </button>

    <nav class="sidebar__nav" aria-label="Main navigation">
        <a class="nav-link" href="{{ route('dashboard') }}" title="Dashboard" data-nav-keywords="home overview start" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <x-icon name="dashboard" />
            <span>Dashboard</span>
        </a>

        @if ($user->isStudent())
            <div class="sidebar__label">My work</div>
            <a class="nav-link" href="{{ route('student.proposal.show') }}" title="My proposal" data-nav-keywords="title abstract edit draft submit" @if (request()->routeIs('student.proposal.*')) aria-current="page" @endif>
                <x-icon name="document" />
                <span>My proposal</span>
            </a>
        @endif

        @if ($user->isChair())
            <div class="sidebar__label">Department</div>
            <a class="nav-link" href="{{ route('chair.proposals.index') }}" title="Review queue" data-nav-keywords="proposals review approve reject decide queue" @if (request()->routeIs('chair.proposals.*')) aria-current="page" @endif>
                <x-icon name="document" />
                <span>Review queue</span>
            </a>
            <a class="nav-link" href="{{ route('chair.advisers.index') }}" title="Advisers & load" data-nav-keywords="faculty capacity assignment workload" @if (request()->routeIs('chair.advisers.*')) aria-current="page" @endif>
                <x-icon name="users" />
                <span>Advisers &amp; load</span>
            </a>
            <a class="nav-link" href="{{ route('chair.analytics.index') }}" title="Analytics" data-nav-keywords="reports funnel similarity statistics" @if (request()->routeIs('chair.analytics.*')) aria-current="page" @endif>
                <x-icon name="bar-chart" />
                <span>Analytics</span>
            </a>
        @endif

        @if ($user->isAdviser())
            <div class="sidebar__label">Supervision</div>
            <a class="nav-link" href="{{ route('adviser.advisees.index') }}" title="My advisees" data-nav-keywords="groups students supervise" @if (request()->routeIs('adviser.advisees.*')) aria-current="page" @endif>
                <x-icon name="user-check" />
                <span>My advisees</span>
            </a>
        @endif

        @if ($user->isAdmin())
            <div class="sidebar__label">Administration</div>
            <a class="nav-link" href="{{ route('admin.users.index') }}" title="User management" data-nav-keywords="accounts people roles" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                <x-icon name="users" />
                <span>Users</span>
            </a>
            <a class="nav-link" href="{{ route('admin.terms.index') }}" title="Academic terms" data-nav-keywords="semester school year window" @if (request()->routeIs('admin.terms.*')) aria-current="page" @endif>
                <x-icon name="calendar" />
                <span>Terms</span>
            </a>
            <a class="nav-link" href="{{ route('admin.reference.index') }}" title="Reference data" data-nav-keywords="departments programs specializations setup" @if (request()->routeIs('admin.reference.*')) aria-current="page" @endif>
                <x-icon name="database" />
                <span>Reference data</span>
            </a>
            <a class="nav-link" href="{{ route('admin.faculty.index') }}" title="Faculty profiles" data-nav-keywords="advisers capacity specializations" @if (request()->routeIs('admin.faculty.*')) aria-current="page" @endif>
                <x-icon name="user" />
                <span>Faculty</span>
            </a>
            <a class="nav-link" href="{{ route('admin.audit.index') }}" title="Audit trail" data-nav-keywords="history log changes" @if (request()->routeIs('admin.audit.*')) aria-current="page" @endif>
                <x-icon name="activity" />
                <span>Audit trail</span>
            </a>
            <a class="nav-link" href="{{ route('admin.system') }}" title="System health" data-nav-keywords="status backup database health" @if (request()->routeIs('admin.system')) aria-current="page" @endif>
                <x-icon name="server" />
                <span>System health</span>
            </a>
        @endif
    </nav>

    <div class="sidebar__foot">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link nav-button" title="Sign out">
                <x-icon name="logout" />
                <span>Sign out</span>
            </button>
        </form>
        <div class="sidebar__note">
            Press <span class="mono">⌘K</span> to search. All decisions are logged.
        </div>
    </div>
</aside>
