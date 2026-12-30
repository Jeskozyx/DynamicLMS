<?php

namespace App\Providers;

use App\Models\Classroom;
use App\Models\PracticeSession;
use App\Models\RemedialRecommendation;
use App\Policies\ClassroomPolicy;
use App\Policies\RemedialPolicy;
use App\Policies\StudentProgressPolicy;
use App\Services\Mastery\MasteryCalculatorInterface;
use App\Services\Mastery\SimpleAccuracyCalculator;
use App\Services\Settings\LmsSettingsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MasteryCalculatorInterface::class, SimpleAccuracyCalculator::class);
    }

    public function boot(LmsSettingsService $settings): void
    {
        Gate::policy(PracticeSession::class, StudentProgressPolicy::class);
        Gate::policy(RemedialRecommendation::class, RemedialPolicy::class);
        Gate::policy(Classroom::class, ClassroomPolicy::class);

        $settings->applyToConfig();
    }
}
