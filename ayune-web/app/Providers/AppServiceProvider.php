<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Auto-generate lokasi Indonesia jika file belum ada
        if (!file_exists(storage_path('app/indonesian_locations.json'))
            && !file_exists(database_path('data/indonesian_locations.json'))) {
            try {
                Artisan::call('location:generate');
            } catch (\Throwable $e) {
                // Jangan crash app kalau generate gagal (misal tidak ada internet)
                \Log::warning('Auto-generate location data gagal: ' . $e->getMessage());
            }
        }
    }
}
