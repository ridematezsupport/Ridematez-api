<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Ensures safe index lengths on older XAMPP MariaDB/MySQL setups.
        Schema::defaultStringLength(191);

        // Use custom table name: access_tokens_table
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
