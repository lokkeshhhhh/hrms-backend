<?php

namespace App\Providers;

use App\Enums\ObserverModel;
use App\Observers\GlobalModelObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (ObserverModel::cases() as $observed) {
            $observed->model()::observe(GlobalModelObserver::class);
        }
    }
}
