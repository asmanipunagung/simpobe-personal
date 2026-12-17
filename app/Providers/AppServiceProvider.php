<?php

namespace App\Providers;

use App\Http\Middleware\EnsureNotPlaceholder;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\EnsureVisitorPagePassword;
use App\Livewire\Profile\UpdateProfileInformationForm;
use App\Models\PenilaianKomponen;
use App\Models\Portofolio;
use App\Models\Rps;
use App\Policies\PenilaianKomponenPolicy;
use App\Policies\PortofolioPolicy;
use App\Policies\RpsPolicy;
use App\Support\OwnerCredentials;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        if (config('simpobe.personal_mode') && ! $this->app->runningInConsole()) {
            OwnerCredentials::assertConfigured();
        }

        Gate::policy(Rps::class, RpsPolicy::class);
        Gate::policy(Portofolio::class, PortofolioPolicy::class);
        Gate::policy(PenilaianKomponen::class, PenilaianKomponenPolicy::class);

        Livewire::component('profile.update-profile-information-form', UpdateProfileInformationForm::class);
        Livewire::addPersistentMiddleware([
            EnsureVisitorPagePassword::class,
            EnsureNotPlaceholder::class,
            EnsureUserRole::class,
        ]);
    }
}
