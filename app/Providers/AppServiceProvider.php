<?php

namespace App\Providers;

use App\Models\AcademicTerm;
use App\Models\AdviserAssignment;
use App\Models\CapstoneGroup;
use App\Models\FacultyProfile;
use App\Models\FacultyRole;
use App\Models\Proposal;
use App\Models\ProposalComment;
use App\Observers\AdviserAssignmentObserver;
use App\Observers\CapstoneGroupObserver;
use App\Observers\ProposalCommentObserver;
use App\Observers\ProposalObserver;
use App\Policies\CapstoneGroupPolicy;
use App\Policies\FacultyProfilePolicy;
use App\Policies\FacultyRolePolicy;
use App\Policies\ProposalPolicy;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Repositories\Eloquent\AdviserRepository;
use App\Repositories\Eloquent\ProposalRepository;
use App\Services\External\OpenAlexClient;
use App\Services\Similarity\JaccardStrategy;
use App\Services\Similarity\KeywordOverlapStrategy;
use App\Services\Similarity\SimilarityEngine;
use App\Services\Similarity\TrigramStrategy;
use App\Support\TextNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TextNormalizer::class, function () {
            return new TextNormalizer(config('thesishub.stopwords'));
        });

        $this->app->bind(ProposalRepositoryInterface::class, ProposalRepository::class);
        $this->app->bind(AdviserRepositoryInterface::class, AdviserRepository::class);

        // Observers carry the "old values" of a change from the updating event
        // to the updated event. Laravel resolves the observer class per event
        // by default, which would hand those two events different instances
        // and silently lose the buffer — so they are registered as singletons.
        $this->app->singleton(ProposalObserver::class);
        $this->app->singleton(CapstoneGroupObserver::class);
        $this->app->singleton(AdviserAssignmentObserver::class);
        $this->app->singleton(ProposalCommentObserver::class);

        // The strategy list is explicit rather than tag-scanned. Three
        // algorithms are not enough to justify a discovery mechanism, and an
        // explicit list is the thing a panellist can read and verify.
        $this->app->singleton(SimilarityEngine::class, function ($app) {
            return new SimilarityEngine(
                $app->make(ProposalRepositoryInterface::class),
                $app->make(TextNormalizer::class),
                [
                    new JaccardStrategy,
                    new TrigramStrategy,
                    new KeywordOverlapStrategy,
                ],
            );
        });

        $this->app->singleton(OpenAlexClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Proposal::observe(ProposalObserver::class);
        CapstoneGroup::observe(CapstoneGroupObserver::class);
        AdviserAssignment::observe(AdviserAssignmentObserver::class);
        ProposalComment::observe(ProposalCommentObserver::class);

        // Registered explicitly rather than relying on convention discovery:
        // a policy that silently fails to attach is an authorization hole that
        // looks like a working page.
        Gate::policy(Proposal::class, ProposalPolicy::class);
        Gate::policy(CapstoneGroup::class, CapstoneGroupPolicy::class);
        Gate::policy(FacultyProfile::class, FacultyProfilePolicy::class);
        Gate::policy(FacultyRole::class, FacultyRolePolicy::class);

        Paginator::defaultView('pagination.thesishub');
        Paginator::defaultSimpleView('pagination.thesishub');

        // Every screen is a handful of relations away from a table that sits in
        // a loop — the chair ledgers, the adviser load board. Failing loudly in
        // development and in the test suite turns an N+1 into a fix, instead of
        // a slow page nobody can explain six months later.
        Model::preventLazyLoading(! app()->isProduction());

        // The rail shows the active term on every authenticated screen. One
        // composer keeps that definition out of every controller.
        View::composer('partials.sidebar', function ($view): void {
            $view->with('sidebarTerm', AcademicTerm::active()->first());
        });

        $this->configureRateLimiting();
    }

    /**
     * API rate limits.
     *
     * The similarity preview is the expensive endpoint — it compares a title
     * against up to 250 stored ones on every keystroke pause — so it gets a
     * tighter budget than ordinary reads. Without this, one open tab with a
     * key held down is a denial of service against your own demo.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('similarity-preview', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->input('email').'|'.$request->ip());
        });
    }
}
