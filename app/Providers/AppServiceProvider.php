<?php

namespace App\Providers;

use App\Services\Mastery\MasteryCalculatorInterface;
use App\Services\Mastery\SimpleAccuracyCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MasteryCalculatorInterface::class, SimpleAccuracyCalculator::class);
    }

    public function boot(): void
    {
        //
    }
}
