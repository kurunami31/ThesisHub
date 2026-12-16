<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\FacultyRoleName;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * One account.
 *
 * `users.account_type` answers the coarse question — student, faculty or
 * administrator. What a faculty member may actually do is answered by the
 * grants in `faculty_roles`, because one person can advise two groups, chair a
 * panel and coordinate a program at the same time.
 *
 * DEPRECATED: `users.role` is the old single-role column. It is still read by
 * reports, the API payload and older tests, and it is still written so those
 * readers keep working, but new code must branch on `account_type` and
 * `hasFacultyRole()` instead. It can be dropped once nothing reads it.
 *
 * The web guard authenticates with the session; the API guard authenticates
 * with a Sanctum token. Both resolve to this same model.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'account_type',
        'is_active',
        'last_login_at',
    ];

    /**
     * Never serialised. `password` would be a hash rather than plaintext, but
     * a hash is still a credential worth stealing, and `remember_token` is a
     * login credential in its own right.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'account_type' => AccountType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keep the deprecated column and the new one in step while both exist.
     *
     * Without this, every place that still writes `role` — the seeder, the
     * factories, older tests, the admin forms in Phase 2 — would leave
     * `account_type` at its default and quietly lock the person out. Doing it
     * once here also means the Phase 2 forms only have to write one of them.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $roleDirty = $user->isDirty('role');
            $typeDirty = $user->isDirty('account_type');

            if ($roleDirty && ! $typeDirty) {
                $user->account_type = AccountType::fromLegacyRole($user->role)->value;

                return;
            }

            if ($typeDirty && ! $roleDirty) {
                $type = $user->account_type;
                $type = $type instanceof AccountType
                    ? $type
                    : AccountType::tryFrom((string) $type);

                if ($type !== null) {
                    $user->role = match ($type) {
                        AccountType::Student => Role::Student,
                        AccountType::Admin => Role::Admin,
                        // Faculty is the coarse type; "adviser" is the least
                        // surprising legacy value. Specific jobs live in
                        // faculty_roles, not in this column.
                        AccountType::Faculty => Role::Adviser,
                    };
                }
            }
        });
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function facultyProfile(): HasOne
    {
        return $this->hasOne(FacultyProfile::class);
    }

    /**
     * Every job this person holds, active or revoked. Use the query scopes on
     * FacultyRole (active(), forRole()) to narrow it.
     */
    public function facultyRoles(): HasManyThrough
    {
        return $this->hasManyThrough(
            FacultyRole::class,
            FacultyProfile::class,
            'user_id',
            'faculty_profile_id',
        );
    }

    public function proposalComments(): HasMany
    {
        return $this->hasMany(ProposalComment::class);
    }

    /**
     * The coarse kind of account, derived from the deprecated column when the
     * model predates the new one (a freshly instantiated User, for example).
     */
    public function accountType(): AccountType
    {
        $type = $this->account_type;

        if ($type instanceof AccountType) {
            return $type;
        }

        return AccountType::fromLegacyRole($this->role);
    }

    public function isStudent(): bool
    {
        return $this->accountType() === AccountType::Student;
    }

    public function isFaculty(): bool
    {
        return $this->accountType() === AccountType::Faculty;
    }

    public function isAdmin(): bool
    {
        return $this->accountType() === AccountType::Admin;
    }

    /**
     * Transitional shim. Phase 4 replaces the call sites with the individual
     * roles it actually needs (adviser, panel chair, program head), but until
     * then this keeps every existing controller and policy behaving exactly
     * as it did: the adviser queue is still for advisers.
     *
     * The legacy fallback only applies while the `faculty_roles` table is
     * empty — an un-migrated database or an isolated test that still builds
     * users from the old column. Once any grant exists, grants are
     * authoritative: a faculty member with no adviser grant is not an adviser,
     * which is what stops a panel member from inheriting the adviser queue.
     */
    public function isAdviser(): bool
    {
        if ($this->hasFacultyRole(FacultyRoleName::Adviser)) {
            return true;
        }

        return $this->legacyRoleFallbackIsActive() && $this->role === Role::Adviser;
    }

    /**
     * Transitional shim, same reasoning as isAdviser(). The chair is a
     * program_head grant; the legacy comparison keeps an un-migrated database
     * and the older tests working.
     */
    public function isChair(): bool
    {
        if ($this->hasFacultyRole(FacultyRoleName::ProgramHead)) {
            return true;
        }

        return $this->legacyRoleFallbackIsActive() && $this->role === Role::Chair;
    }

    /**
     * See isAdviser(). Cached per model instance so a page that asks several
     * times does not run the same EXISTS query in the sidebar and the policy.
     */
    private function legacyRoleFallbackIsActive(): bool
    {
        return $this->legacyRoleFallback ??= ! FacultyRole::query()->exists();
    }

    /**
     * Does this person hold the job, optionally scoped to a program/term?
     *
     * A grant with a null program applies to every program, and a grant with a
     * null term applies to every term. Omitting the argument means "any
     * scope", which is what navigation and coarse policies want; passing a
     * program id narrows it, which is what the Phase 4 queues will do.
     */
    public function hasFacultyRole(
        FacultyRoleName|string $role,
        Program|int|null $program = null,
        AcademicTerm|int|null $term = null,
    ): bool {
        $profileId = FacultyProfile::where('user_id', $this->id)->value('id');

        if ($profileId === null) {
            return false;
        }

        $programId = $program instanceof Program ? $program->id : $program;
        $termId = $term instanceof AcademicTerm ? $term->id : $term;

        return FacultyRole::query()
            ->where('faculty_profile_id', $profileId)
            ->where('role', $role instanceof FacultyRoleName ? $role->value : $role)
            ->whereNull('revoked_at')
            ->when($programId !== null, function ($query) use ($programId): void {
                $query->where(function ($inner) use ($programId): void {
                    $inner->whereNull('program_id')->orWhere('program_id', $programId);
                });
            })
            ->when($termId !== null, function ($query) use ($termId): void {
                $query->where(function ($inner) use ($termId): void {
                    $inner->whereNull('academic_term_id')->orWhere('academic_term_id', $termId);
                });
            })
            ->exists();
    }

    /**
     * Active grants, loaded for badge lists. Relations are eager-loaded at the
     * call site so this does not turn an index page into an N+1.
     *
     * @return array<int, FacultyRole>
     */
    public function activeFacultyRoles(): array
    {
        $profileId = FacultyProfile::where('user_id', $this->id)->value('id');

        if ($profileId === null) {
            return [];
        }

        return FacultyRole::query()
            ->with(['program', 'academicTerm'])
            ->where('faculty_profile_id', $profileId)
            ->whereNull('revoked_at')
            ->orderBy('role')
            ->get()
            ->all();
    }

    /**
     * Two letters for the avatar chip. Falls back to the email's first letter
     * so a single-word name still renders something sensible.
     */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        $initials = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $initials .= mb_strtoupper(mb_substr($part, 0, 1));

            if (mb_strlen($initials) === 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr($this->email, 0, 1));
    }
}
