<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('app.admin_path'))
            ->login()
            ->brandName('Territorial Army · Admin')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('assets/mark.svg'))
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                'panels::head.end',
                fn () => new \Illuminate\Support\HtmlString(
                    app(\Illuminate\Foundation\Vite::class)(['resources/css/admin.css'])->toHtml()
                ),
            )
            ->navigationGroups([
                'Commerce',
                'Content',
                'Study Material',
                'People & Exams',
            ])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('Add Study Material')
                    ->group('Study Material')->sort(1)
                    ->icon('heroicon-o-plus-circle')
                    ->url(fn () => \App\Filament\Resources\StudyMaterials\StudyMaterialResource::getUrl('create'))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.study-materials.create')),
                \Filament\Navigation\NavigationItem::make('View Study Material')
                    ->group('Study Material')->sort(2)
                    ->icon('heroicon-o-academic-cap')
                    ->url(fn () => \App\Filament\Resources\StudyMaterials\StudyMaterialResource::getUrl('index'))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.study-materials.index', 'filament.admin.resources.study-materials.edit')),
                \Filament\Navigation\NavigationItem::make('Upload Study Material PDF')
                    ->group('Study Material')->sort(3)
                    ->icon('heroicon-o-arrow-up-tray')
                    ->url(fn () => \App\Filament\Resources\Pdfs\PdfResource::getUrl('create', ['category' => \App\Models\Pdf::CATEGORY_STUDY_MATERIAL]))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.pdfs.create') && request()->query('category') === \App\Models\Pdf::CATEGORY_STUDY_MATERIAL),
                \Filament\Navigation\NavigationItem::make('Study Material PDFs')
                    ->group('Study Material')->sort(4)
                    ->icon('heroicon-o-document-text')
                    ->url(fn () => \App\Filament\Resources\Pdfs\PdfResource::getUrl('index', ['tab' => \App\Models\Pdf::CATEGORY_STUDY_MATERIAL]))
                    ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.pdfs.index') && request()->query('tab') === \App\Models\Pdf::CATEGORY_STUDY_MATERIAL),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                \App\Filament\Widgets\SubscriberStatsWidget::class,
                \App\Filament\Widgets\QuickActionsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
