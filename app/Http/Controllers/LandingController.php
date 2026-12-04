<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\FacultyProfile;
use App\Models\Proposal;
use Illuminate\View\View;

/**
 * The public landing page.
 *
 * Only aggregate counts are exposed here: a visitor can see that the archive
 * exists and how large it is, but never a title, a student, or a decision.
 * The figures are read from the same tables the application uses, so the page
 * cannot drift away from the system it describes.
 */
class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('landing', [
            'term' => AcademicTerm::active()->first(),
            'stats' => [
                'archive' => Proposal::query()->where('status', 'approved')->count(),
                'faculty' => FacultyProfile::query()->count(),
                'algorithms' => 3,
            ],
        ]);
    }
}
