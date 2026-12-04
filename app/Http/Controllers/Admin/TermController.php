<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTermRequest;
use App\Http\Requests\Admin\UpdateTermRequest;
use App\Models\AcademicTerm;
use App\Models\Proposal;
use App\Services\Admin\TermManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TermController extends Controller
{
    public function __construct(
        private TermManager $terms,
    ) {}

    public function index(Request $request): View
    {
        $query = AcademicTerm::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($terms) use ($search): void {
                $terms->where('school_year', 'like', "%{$search}%")
                    ->orWhere('semester', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $terms = $query->latest('school_year')->latest('semester')->paginate(20)->withQueryString();

        return view('admin.terms.index', ['terms' => $terms]);
    }

    public function create(): View
    {
        return view('admin.terms.create');
    }

    public function store(StoreTermRequest $request): RedirectResponse
    {
        $this->terms->create($request->validated());

        return redirect()->route('admin.terms.index')
            ->with('flash', ['type' => 'success', 'message' => 'Term created.']);
    }

    public function edit(AcademicTerm $term): View
    {
        return view('admin.terms.edit', ['term' => $term]);
    }

    public function update(UpdateTermRequest $request, AcademicTerm $term): RedirectResponse
    {
        $term->update($request->validated());

        return redirect()->route('admin.terms.index')
            ->with('flash', ['type' => 'success', 'message' => 'Term updated.']);
    }

    public function activate(Request $request, AcademicTerm $term): RedirectResponse
    {
        try {
            $this->terms->activate($term);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['term' => $e->getMessage()]);
        }

        return redirect()->route('admin.terms.index')
            ->with('flash', ['type' => 'success', 'message' => 'Term activated.']);
    }

    public function destroy(Request $request, AcademicTerm $term): RedirectResponse
    {
        if ($term->is_active) {
            return back()->withErrors(['term' => 'Cannot delete the active term. Deactivate it first.']);
        }

        $hasProposals = Proposal::whereHas('group', function ($query) use ($term) {
            $query->where('academic_term_id', $term->id);
        })->exists();
        if ($hasProposals) {
            return back()->withErrors(['term' => 'Cannot delete a term that has proposals.']);
        }

        $term->delete();

        return redirect()->route('admin.terms.index')
            ->with('flash', ['type' => 'success', 'message' => 'Term deleted.']);
    }
}
