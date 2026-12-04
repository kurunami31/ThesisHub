<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdviseeController extends Controller
{
    public function __construct(
        private readonly AdviserRepositoryInterface $advisers,
    ) {}

    public function index(Request $request): View
    {
        $profile = $request->user()->facultyProfile()->with('specializations')->firstOrFail();

        $groups = $profile->capstoneGroups()
            ->with(['leader.user', 'program', 'latestProposal.specialization'])
            ->whereIn('status', ['forming', 'active'])
            ->orderBy('code')
            ->get();

        return view('adviser.advisees.index', [
            'profile' => $profile,
            'groups' => $groups,
            'loadRow' => $this->advisers->loadBoard()->firstWhere('faculty_profile_id', $profile->id),
        ]);
    }
}
