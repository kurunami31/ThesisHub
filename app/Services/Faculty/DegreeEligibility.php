<?php

namespace App\Services\Faculty;

use App\Enums\FacultyRoleName;
use App\Models\FacultyProfile;
use App\Models\Program;
use Illuminate\Support\Str;

/**
 * Decides whether a faculty member's degree fits a program.
 *
 * "Fit" is deliberately generous and driven by configuration: the department
 * hires across IT, CS and IS, so a Computer Science graduate is a valid
 * adviser for an IT capstone. The rule being encoded is "related field", not
 * "identical programme code".
 *
 * The service returns a reason rather than a bare boolean. The administrator
 * who is blocked needs to see why, and the audit row that records an override
 * needs to quote the check that was overridden.
 */
class DegreeEligibility
{
    /**
     * Null when the appointment is allowed; otherwise a sentence explaining
     * what is wrong with the record.
     */
    public function reasonAgainst(
        FacultyProfile $profile,
        FacultyRoleName $role,
        ?Program $program,
    ): ?string {
        // Administrative staff are exempt, and a role with no program scope
        // (the department-wide program head) has no single program to match.
        if (! $role->requiresDegree() || $program === null) {
            return null;
        }

        $field = $this->normalise($profile->degree_field);

        if ($field === '') {
            return 'the degree field is not recorded yet; an administrator must add it first';
        }

        $keywords = $this->keywordsFor($program);

        if ($keywords === []) {
            // No keyword list for this program means no rule was configured,
            // and inventing one at runtime would block people for no reason.
            return null;
        }

        foreach ($keywords as $keyword) {
            if (Str::contains($field, $keyword)) {
                return null;
            }
        }

        return sprintf(
            'their degree field "%s" is not among the fields accepted for %s (%s)',
            $profile->degree_field,
            $program->code,
            implode(', ', $keywords),
        );
    }

    public function allows(
        FacultyProfile $profile,
        FacultyRoleName $role,
        ?Program $program,
    ): bool {
        return $this->reasonAgainst($profile, $role, $program) === null;
    }

    /**
     * @return array<int, string>
     */
    private function keywordsFor(Program $program): array
    {
        $all = config('thesishub.faculty.degree_keywords', []);

        $keywords = $all[$program->code] ?? [];

        return array_values(array_filter(array_map(
            fn ($keyword): string => $this->normalise((string) $keyword),
            $keywords,
        )));
    }

    private function normalise(?string $value): string
    {
        return Str::of((string) $value)->lower()->squish()->toString();
    }
}
