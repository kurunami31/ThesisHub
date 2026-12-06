# Design Patterns in ThesisHub

This document explains the design patterns actually implemented in the
codebase, where to find them, and why they make the system easier to maintain.
It is written for the panel presentation: every claim below points at a real
class.

The two patterns the rubric requires are **Repository** and **Strategy**.
Three supporting patterns (**State Machine**, **Observer**, and **Service
Layer**) are also implemented and are listed because they carry the same
benefit: a rule is defined once instead of being copied into every controller.

---

## 1. Repository Pattern (required)

**Files**

- `app/Repositories/Contracts/ProposalRepositoryInterface.php`
- `app/Repositories/Contracts/AdviserRepositoryInterface.php`
- `app/Repositories/Eloquent/ProposalRepository.php`
- `app/Repositories/Eloquent/AdviserRepository.php`
- Bound in `app/Providers/AppServiceProvider.php`

**Purpose.** The Repository pattern puts every database query behind an
interface. Controllers and services depend on the interface, not on Eloquent.
The interface is the contract for "what a proposal query looks like"; the
Eloquent class is one implementation of that contract.

**How it improves the system**

- **One definition of a query.** The chair's review queue is defined once in
  `paginateForChair()`. The web controller, the API controller, and the export
  all call the same method, so the queue cannot drift between screens.
- **Testability.** A feature test can bind a fake repository with
  `$this->app->instance(ProposalRepositoryInterface::class, $fake)` instead of
  seeding a whole database.
- **Clear seams.** The expensive "load every candidate's tokens in one query"
  logic lives in `tokenMap()`; the similarity engine never sees SQL.
- **Swappable storage.** The system could move proposal reads to a cache or a
  read replica without touching a controller. The project will not do that, but
  the boundary is what makes the code easy to reason about.

**Example**

```php
final class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalRepositoryInterface $proposals,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->proposals->paginateForChair($filters, $perPage);
        // ...
    }
}
```

`AppServiceProvider` binds the interface to the Eloquent implementation:

```php
$this->app->bind(ProposalRepositoryInterface::class, ProposalRepository::class);
```

---

## 2. Strategy Pattern (required)

**Files**

- `app/Services/Similarity/SimilarityStrategy.php` (interface)
- `app/Services/Similarity/JaccardStrategy.php`
- `app/Services/Similarity/TrigramStrategy.php`
- `app/Services/Similarity/KeywordOverlapStrategy.php`
- `app/Services/Similarity/SimilarityEngine.php` (the context)
- `app/Enums/SimilarityAlgorithm.php`

**Purpose.** Title matching can be measured in more than one way. Each
algorithm implements the same `score(TitleDocument $a, TitleDocument $b)`
contract, and `SimilarityEngine` selects one at runtime. The engine contains no
arithmetic itself; it only resolves a strategy and runs it.

**How it improves the system**

- **Open/closed behaviour.** A fourth algorithm (for example, cosine
  similarity) is a new class plus a new enum case. `SimilarityEngine` does not
  change.
- **Comparable results.** Because every algorithm returns the same `float`
  score, the three scores can be averaged or compared without special cases.
- **Testable in isolation.** `SimilarityStrategiesTest` tests each algorithm
  directly; `SimilarityEngine` tests composition.
- **Configuration without code changes.** The default algorithm comes from
  `config/thesishub.php`, so the chair can switch the active measure without a
  deployment.

**Example**

```php
final class SimilarityEngine
{
    /** @var array<string, SimilarityStrategy> */
    private array $strategies = [];

    public function __construct(iterable $strategies)
    {
        foreach ($strategies as $strategy) {
            $this->strategies[$strategy->algorithm()->value] = $strategy;
        }
    }

    public function score(TitleDocument $a, TitleDocument $b, ?SimilarityAlgorithm $algorithm = null): float
    {
        return $this->strategy($algorithm)->score($a, $b);
    }
}
```

The strategies are registered explicitly in `AppServiceProvider`:

```php
new SimilarityEngine(
    $app->make(ProposalRepositoryInterface::class),
    $app->make(TextNormalizer::class),
    [new JaccardStrategy, new TrigramStrategy, new KeywordOverlapStrategy],
);
```

---

## 3. State Machine (supporting)

**Files**

- `app/Services/Proposals/ProposalStateMachine.php`
- `app/Enums/ProposalStatus.php`
- Database trigger `trg_proposals_status_guard` (migration)

**Purpose.** A proposal has a lifecycle:
`draft → submitted → under_review → approved / rejected / revision`.
`ProposalStateMachine::transition()` is the only sanctioned way to change
status. It checks the allowed transition, checks who may perform it, runs the
expensive similarity guard on submission, and applies side effects inside one
transaction.

**Why it matters.** A controller cannot accidentally approve a draft or submit
an approved proposal. The same rule applies to the web UI and the API because
both call the same service. The database trigger repeats the graph so even a
manual SQL statement cannot create an impossible state. The duplication is
intentional: the service produces good error messages, the trigger is the
last line of defence.

**Example**

```php
$this->state->transition($proposal, ProposalStatus::Submitted, $request->user());
```

Illegal transitions throw `InvalidProposalTransitionException`; a duplicate
title throws `ProposalBlockedException` with the offending matches attached.

---

## 4. Observer Pattern (supporting)

**Files**

- `app/Observers/ProposalObserver.php`
- `app/Observers/CapstoneGroupObserver.php`
- `app/Observers/AdviserAssignmentObserver.php`
- `app/Observers/ProposalCommentObserver.php`
- Registered in `AppServiceProvider`

**Purpose.** Cross-cutting side effects (audit entries, notifications, and
cache invalidation) are attached to model events instead of being repeated in
controllers. When a proposal is updated, `ProposalObserver` writes the audit
record with the old and new values; the controller stays focused on the HTTP
request.

**Why it matters.** Every write path — web form, API, seeder, future console
command — produces the same audit trail because the observer listens to the
model, not to a route. Observers are registered as singletons so the "old
values" captured on `updating` are still available on `updated`.

---

## 5. Service Layer (supporting)

**Files**

- `app/Services/Proposals/ProposalDraftService.php`
- `app/Services/Proposals/ProposalStateMachine.php`
- `app/Services/Admin/UserProvisioner.php`
- `app/Services/Admin/TermManager.php`
- `app/Services/AuditLogger.php`
- `app/Services/External/OpenAlexClient.php`

**Purpose.** A use case that spans more than one model or side effect lives in
a service, not in a controller. Creating a user with the right profile, closing
the previous term when a new one is activated, and enriching a proposal with
OpenAlex data are all examples.

**Why it matters.** Controllers stay thin and readable; the business rule can
be called from a test, a command, or the API without duplicating it. Services
receive their dependencies through constructor injection, which makes them
easy to substitute in tests.

---

## 6. Dependency Injection and Policies (supporting)

- Constructor injection is used throughout controllers and services; the
  Laravel container resolves the interfaces bound in `AppServiceProvider`.
- `app/Policies/ProposalPolicy.php` and `CapstoneGroupPolicy.php` centralise
  authorization. The state machine answers *what* transition is legal; the
  policy answers *who* may request it. Keeping them separate means a reviewer
  can read one file to understand each question.

---

## Summary for the panel

| Pattern | Where | Benefit demonstrated |
| --- | --- | --- |
| Repository | `app/Repositories` | One query definition shared by web + API; testable; swappable |
| Strategy | `app/Services/Similarity` | Three interchangeable algorithms; add one without editing the engine |
| State Machine | `ProposalStateMachine` + trigger | Illegal status changes are impossible in every entry point |
| Observer | `app/Observers` | Audit/notification side effects apply to every write path |
| Service Layer | `app/Services` | Multi-model use cases are reusable and testable |
| Policy | `app/Policies` | Authorization is separate from lifecycle and centralised |
