<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Saat pengembangan: lazy-loading (masalah N+1) langsung memunculkan galat agar cepat ketahuan
        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            DB::prohibitDestructiveCommands(); // migrate:fresh dsb. diblokir di produksi
        }
    }
}
