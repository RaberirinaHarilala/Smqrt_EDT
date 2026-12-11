<?php
namespace App\Providers\Filament;

use Filament\Http\Middleware\{Authenticate,AuthenticateSession,DisableBladeIconComponents,DispatchServingFilamentEvent};
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\{AddQueuedCookiesToResponse,EncryptCookies};
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->login()
            ->brandName('Smart EDT · Administration')->colors(['primary'=>Color::Indigo])
            ->discoverResources(in:app_path('Filament/Resources'),for:'App\\Filament\\Resources')
            ->pages([\Filament\Pages\Dashboard::class])
            ->navigationItems([\Filament\Navigation\NavigationItem::make('Espace Smart EDT')->url('/dashboard')->icon('heroicon-o-arrow-left')])
            ->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,AuthenticateSession::class,ShareErrorsFromSession::class,VerifyCsrfToken::class,SubstituteBindings::class,DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class]);
    }
}
