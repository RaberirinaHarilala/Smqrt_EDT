<?php
namespace App\Providers;
use App\Models\{Cours,User};
use App\Observers\CoursObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        Gate::define('manage-edt',fn(User $user)=>$user->is_admin);
        Cours::observe(CoursObserver::class);
    }
}
