@php($user = auth()->user())

<aside class="sidebar" id="sidebar" data-sidebar data-open="false">
    <div class="sidebar__brand">
        <a href="{{ route('dashboard') }}" aria-label="ThesisHub — dashboard">
            <img src="{{ asset('brand/logo-white.png') }}" alt="ThesisHub" width="196" height="37">
            <img class="sidebar__mark" src="{{ asset('brand/mark.png') }}" alt="" width="32" height="33">
        </a>
        <div class="sidebar__term">{{ $sidebarTerm?->label() ?? 'No active term' }}</div>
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
        <a class="nav-link" href="{{ route('dashboard') }}" title="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <x-icon name="dashboard" />
            <span>Dashboard</span>
        </a>

        @if ($user->isStudent())
            <div class="sidebar__label">My work</div>
            <a class="nav-link" href="{{ route('student.proposal.show') }}" title="My proposal" @if (request()->routeIs('student.proposal.*')) aria-current="page" @endif>
                <x-icon name="document" />
                <span>My proposal</span>
            </a>
        @endif

        @if ($user->isChair())
            <div class="sidebar__label">Department</div>
            <a class="nav-link" href="{{ route('chair.proposals.index') }}" title="Review queue" @if (request()->routeIs('chair.proposals.*')) aria-current="page" @endif>
                <x-icon name="document" />
                <span>Review queue</span>
            </a>
            <a class="nav-link" href="{{ route('chair.advisers.index') }}" title="Advisers & load" @if (request()->routeIs('chair.advisers.*')) aria-current="page" @endif>
                <x-icon name="users" />
                <span>Advisers & load</span>
            </a>
            <a class="nav-link" href="{{ route('chair.analytics.index') }}" title="Analytics" @if (request()->routeIs('chair.analytics.*')) aria-current="page" @endif>
                <x-icon name="bar-chart" />
                <span>Analytics</span>
            </a>
        @endif

        @if ($user->isAdviser())
            <div class="sidebar__label">Supervision</div>
            <a class="nav-link" href="{{ route('adviser.advisees.index') }}" title="My advisees" @if (request()->routeIs('adviser.advisees.*')) aria-current="page" @endif>
                <x-icon name="user-check" />
                <span>My advisees</span>
            </a>
        @endif

        @if ($user->isAdmin())
            <div class="sidebar__label">Administration</div>
            <a class="nav-link" href="{{ route('admin.users.index') }}" title="User management" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                <x-icon name="users" />
                <span>Users</span>
            </a>
            <a class="nav-link" href="{{ route('admin.terms.index') }}" title="Academic terms" @if (request()->routeIs('admin.terms.*')) aria-current="page" @endif>
                <x-icon name="calendar" />
                <span>Terms</span>
            </a>
            <a class="nav-link" href="{{ route('admin.reference.index') }}" title="Reference data" @if (request()->routeIs('admin.reference.*')) aria-current="page" @endif>
                <x-icon name="database" />
                <span>Reference data</span>
            </a>
            <a class="nav-link" href="{{ route('admin.faculty.index') }}" title="Faculty profiles" @if (request()->routeIs('admin.faculty.*')) aria-current="page" @endif>
                <x-icon name="user" />
                <span>Faculty</span>
            </a>
            <a class="nav-link" href="{{ route('admin.audit.index') }}" title="Audit trail" @if (request()->routeIs('admin.audit.*')) aria-current="page" @endif>
                <x-icon name="activity" />
                <span>Audit trail</span>
            </a>
            <a class="nav-link" href="{{ route('admin.system') }}" title="System health" @if (request()->routeIs('admin.system')) aria-current="page" @endif>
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
        <div class="mt-2">ThesisHub · Capstone title vetting</div>
    </div>
</aside>