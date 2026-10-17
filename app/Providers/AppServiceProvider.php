<?php

namespace App\Providers;

use App\Http\Responses\AdminLogoutResponse;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Observers\ProductImageObserver;
use App\Observers\ProductVariantObserver;
use App\Policies\ImportPolicy;
use Filament\Actions\Imports\Models\Import;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponse::class, AdminLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment(['testing', 'browser-testing'])) {
            Vite::useHotFile(storage_path('framework/testing-vite.hot'));
        }
        if ($this->app->runningInConsole() && $this->app->environment('local')) {
            ServeCommand::$passthroughVariables[] = 'PHP_INI_SCAN_DIR';
            DevCommands::register('bash scripts/local-server.sh', 'server');
            DevCommands::artisan('schedule:work', 'scheduler');
        }
        Gate::policy(Import::class, ImportPolicy::class);
        ProductVariant::observe(ProductVariantObserver::class);
        ProductImage::observe(ProductImageObserver::class);
    }
}
