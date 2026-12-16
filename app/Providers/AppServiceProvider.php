<?php

namespace App\Providers;

use App\Listeners\UpdateLastLogin;
use App\Models\Layer;
use App\Models\User;
use App\Models\Basemap;
use App\Observers\LayerObserver;
use App\Policies\BasemapPolicy;
use App\Policies\LayerPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;
use App\Policies\RolePolicy;

class AppServiceProvider extends AuthServiceProvider
{
    protected $policies = [
        Basemap::class => BasemapPolicy::class,
        Layer::class   => LayerPolicy::class,
        User::class    => UserPolicy::class,
        Role::class    => RolePolicy::class,
    ];

    public function register(): void {}

    public function boot(): void
    {
        $this->registerPolicies();
        Layer::observe(LayerObserver::class);

        // Track waktu dan IP login terakhir secara otomatis
        Event::listen(Login::class, UpdateLastLogin::class);
    }
}