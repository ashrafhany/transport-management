<?php

namespace App\Providers\Filament;

use App\Filament\Pages\AvailabilityChecker;
use App\Filament\Pages\Dashboard;
use App\Models\Trip;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Blue,
                'gray' => Color::Slate,
                'danger' => Color::Rose,
                'info' => Color::Cyan,
                'success' => Color::Emerald,
                'warning' => Color::Orange,
            ])
            ->font('Inter')
            ->brandName('Transport Management')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                \App\Filament\Widgets\TransportStatsOverview::class,
                \App\Filament\Widgets\LatestTrips::class,
                \App\Filament\Widgets\TripsChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                // Get the count of active trips for the badge
                $activeTripsCount = Cache::remember('active_trips_navigation_count', 60, function () {
                    return Trip::inProgress()->count();
                });

                return $builder
                    ->groups([
                        NavigationGroup::make('Transportation')
                            ->items([
                                NavigationItem::make('Dashboard')
                                    ->icon('heroicon-o-home')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.dashboard'))
                                    ->url(fn (): string => Dashboard::getUrl()),
                                NavigationItem::make('Companies')
                                    ->icon('heroicon-o-building-office')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.companies.*'))
                                    ->url(fn (): string => route('filament.admin.resources.companies.index')),
                                NavigationItem::make('Drivers')
                                    ->icon('heroicon-o-user')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.drivers.*'))
                                    ->url(fn (): string => route('filament.admin.resources.drivers.index')),
                                NavigationItem::make('Vehicles')
                                    ->icon('heroicon-o-truck')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.vehicles.*'))
                                    ->url(fn (): string => route('filament.admin.resources.vehicles.index')),
                                NavigationItem::make('Trips')
                                    ->icon('heroicon-o-map')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.trips.*'))
                                    ->url(fn (): string => route('filament.admin.resources.trips.index'))
                                    ->badge($activeTripsCount > 0 ? $activeTripsCount : null, color: 'success'),
                                NavigationItem::make('Availability Checker')
                                    ->icon('heroicon-o-calendar')
                                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.availability-checker'))
                                    ->url(fn (): string => AvailabilityChecker::getUrl()),
                            ]),
                    ]);
            })
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->topNavigation();
    }
}
