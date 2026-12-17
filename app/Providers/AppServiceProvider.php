<?php

namespace App\Providers;

use App\Support\OwnerCredentials;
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
        if (config('simpobe.personal_mode') && ! $this->app->runningInConsole()) {
            OwnerCredentials::assertConfigured();
        }

        \Livewire\Livewire::component('profile.update-profile-information-form', \App\Livewire\Profile\UpdateProfileInformationForm::class);
        \Livewire\Livewire::addPersistentMiddleware([
            \App\Http\Middleware\EnsureVisitorPagePassword::class,
        ]);
    }
}
