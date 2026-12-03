<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Policies\ApiTokenPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\PollPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Category::observe(AuditObserver::class);
        Poll::observe(AuditObserver::class);
        Question::observe(AuditObserver::class);
        QuestionOption::observe(AuditObserver::class);
        ShortLink::observe(AuditObserver::class);
        PollResponse::observe(AuditObserver::class);
        ApiToken::observe(AuditObserver::class);

        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Poll::class, PollPolicy::class);
        Gate::policy(ApiToken::class, ApiTokenPolicy::class);

        Gate::define('admin-mutate', fn (User $user) => $user->isAdmin());
        Gate::define('view-audit', fn (User $user) => $user->isAdmin() || $user->isAnalyst());
    }
}
