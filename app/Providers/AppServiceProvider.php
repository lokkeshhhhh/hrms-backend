<?php

namespace App\Providers;

use App\Enums\ObserverModel;
use App\Models\PersonalAccessToken;
use App\Observers\GlobalModelObserver;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        foreach (ObserverModel::cases() as $observed) {
            $observed->model()::observe(GlobalModelObserver::class);
        }
    }
}
