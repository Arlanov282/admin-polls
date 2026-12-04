<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Observers\AuditObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // журнал действий: один наблюдатель на все изменяемые из админки модели
        foreach ([Category::class, Poll::class, Question::class, QuestionOption::class, ShortLink::class, PollResponse::class, ApiToken::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        // не более 10 отправок опросов в минуту с одного IP
        RateLimiter::for('poll-submit', fn (Request $request) => Limit::perMinute(10)->by('ip:'.$request->ip()));

        // не более 60 запросов в минуту на один API-токен
        RateLimiter::for('api-stats', fn (Request $request) => Limit::perMinute(60)->by('token:'.$request->attributes->get('api_token_id')));
    }
}
