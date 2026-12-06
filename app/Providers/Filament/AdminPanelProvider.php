<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CustomLogin;
use App\Http\Middleware\EnsurePasswordIsChanged;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(CustomLogin::class)
            ->darkMode(false)
            ->brandName('HRIS PPNPN DJPb Lampung')
            ->brandLogo(fn (): View => view('filament.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/logo-djpb.png'))
            ->font('Plus Jakarta Sans')
            ->maxContentWidth(Width::Full)
            ->databaseNotifications()
            ->colors([
                'primary' => Color::hex('#0058A8'), // Biru Perisai Utama Kanwil DJPb
                'warning' => Color::hex('#F8B810'), // Emas Sayap & Padi
                'success' => Color::hex('#007A3D'), // Hijau Kapas
                'danger' => Color::hex('#C62828'),  // Merah Peringatan
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    app(Vite::class)(['resources/css/app.css'])->toHtml().'
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                    <style>
                        :root {
                            --djpb-blue: #0058A8;
                            --djpb-blue-soft: #E8F2FC;
                            --djpb-navy: #0B2A4A;
                            --djpb-navy-deep: #091F3A;
                            --djpb-navy-mid: #103563;
                            --djpb-gold: #F8B810;
                            --djpb-green: #007A3D;
                            --djpb-bg: #EAF0F7;
                            --djpb-surface: #FFFFFF;
                            --djpb-border: #D5E0EC;
                        }

                        /* Canvas Background - Cool Institutional Slate */
                        body.fi-body {
                            background: linear-gradient(180deg, #E4ECF5 0%, #EDF2F8 260px, #EAF0F7 100%) !important;
                            color: #0F172A !important;
                        }

                        /* Topbar - Crisp White with Signature Kemenkeu Blue-to-Gold Accent Strip */
                        .fi-topbar {
                            background-color: rgba(255, 255, 255, 0.96) !important;
                            backdrop-filter: blur(8px) !important;
                            border-bottom: none !important;
                            box-shadow: 0 2px 12px -2px rgba(11, 42, 74, 0.08) !important;
                            position: relative;
                        }
                        .fi-topbar::after {
                            content: "";
                            position: absolute;
                            left: 0;
                            right: 0;
                            bottom: 0;
                            height: 3px;
                            background: linear-gradient(90deg, #091F3A 0%, #0058A8 58%, #F8B810 100%);
                            pointer-events: none;
                        }

                        /* Sidebar - Deep Kemenkeu Executive Navy */
                        .fi-sidebar {
                            background: linear-gradient(180deg, #091F3A 0%, #0E2F59 52%, #0A2344 100%) !important;
                            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
                            box-shadow: 4px 0 24px -8px rgba(9, 31, 58, 0.28) !important;
                        }
                        .fi-sidebar-header {
                            background-color: rgba(7, 24, 46, 0.55) !important;
                            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
                            box-shadow: none !important;
                        }
                        .fi-topbar .fi-logo {
                            display: inline-flex !important;
                            align-items: center !important;
                            height: auto !important;
                        }
                        .fi-sidebar .fi-logo {
                            display: inline-flex !important;
                            align-items: center !important;
                            height: auto !important;
                            background-color: rgba(255, 255, 255, 0.96) !important;
                            padding: 5px 10px !important;
                            border-radius: 12px !important;
                        }
                        .fi-sidebar-group-btn {
                            padding-top: 6px !important;
                            padding-bottom: 6px !important;
                        }
                        .fi-sidebar-group-label {
                            color: rgba(248, 184, 16, 0.88) !important;
                            font-size: 0.7rem !important;
                            font-weight: 700 !important;
                            letter-spacing: 0.06em !important;
                            text-transform: uppercase !important;
                        }
                        .fi-sidebar-group-collapse-btn,
                        .fi-sidebar-group-icon {
                            color: rgba(186, 212, 244, 0.75) !important;
                        }
                        .fi-sidebar-group-collapse-btn:hover {
                            background-color: rgba(255, 255, 255, 0.08) !important;
                            color: #FFFFFF !important;
                        }
                        .fi-sidebar-item-btn {
                            color: #DCE8F8 !important;
                            border-radius: 10px !important;
                            transition: all 0.16s ease !important;
                        }
                        .fi-sidebar-item-btn .fi-sidebar-item-label {
                            color: #DCE8F8 !important;
                            font-weight: 500 !important;
                        }
                        .fi-sidebar-item-btn .fi-sidebar-item-icon {
                            color: #8BB6E8 !important;
                        }
                        .fi-sidebar-item-btn:hover {
                            background-color: rgba(255, 255, 255, 0.09) !important;
                        }
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
                        .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
                            color: #FFFFFF !important;
                        }
                        /* Active Sidebar Item - Luminous Glass Blue + Gold Accent Bar */
                        .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
                        .fi-sidebar-item-active > .fi-sidebar-item-btn {
                            background: linear-gradient(90deg, rgba(0, 88, 168, 0.78) 0%, rgba(0, 88, 168, 0.34) 100%) !important;
                            box-shadow: inset 3.5px 0 0 #F8B810, 0 4px 12px -4px rgba(0, 0, 0, 0.35) !important;
                        }
                        .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
                        .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-label {
                            color: #FFFFFF !important;
                            font-weight: 700 !important;
                        }
                        .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
                        .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-icon {
                            color: #F8B810 !important;
                        }
                        .fi-sidebar-item-grouped-border-part {
                            background-color: rgba(148, 184, 226, 0.25) !important;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar {
                            width: 6px;
                        }
                        .fi-sidebar-nav::-webkit-scrollbar-thumb {
                            background: rgba(255, 255, 255, 0.16);
                            border-radius: 9999px;
                        }

                        /* Page Headings */
                        .fi-header-heading {
                            color: #0B2A4A !important;
                            font-weight: 800 !important;
                            letter-spacing: -0.015em !important;
                        }
                        .fi-breadcrumbs-item-label {
                            color: #475569 !important;
                        }

                        /* Elevated Surfaces - Cards, Sections, Tables, Modals */
                        .fi-section, .fi-ta-ctn, .fi-modal-window {
                            background-color: #FFFFFF !important;
                            border: 1px solid var(--djpb-border) !important;
                            border-radius: 16px !important;
                            box-shadow: 0 4px 16px -4px rgba(11, 42, 74, 0.07), 0 1px 3px rgba(11, 42, 74, 0.04) !important;
                        }
                        .fi-section-header {
                            background: linear-gradient(90deg, #F4F8FD 0%, #FFFFFF 100%) !important;
                            border-bottom: 1px solid #E2EAF4 !important;
                            border-top-left-radius: 16px !important;
                            border-top-right-radius: 16px !important;
                        }
                        .fi-section-header-heading {
                            color: #0B2A4A !important;
                            font-weight: 700 !important;
                        }

                        /* Filament Table Headers & Hover Hierarchy */
                        .fi-ta-header-ctn {
                            background: linear-gradient(90deg, #F6F9FD 0%, #FFFFFF 100%) !important;
                            border-bottom: 1px solid #E2EAF4 !important;
                        }
                        .fi-ta-table thead tr {
                            background-color: #EEF4FB !important;
                            border-bottom: 2px solid #D3E1F1 !important;
                        }
                        .fi-ta-header-cell-label {
                            color: #0B2A4A !important;
                            font-weight: 700 !important;
                            font-size: 0.72rem !important;
                            text-transform: uppercase !important;
                            letter-spacing: 0.03em !important;
                        }
                        .fi-ta-row:hover {
                            background-color: #F4F9FF !important;
                        }

                        /* Dashboard Stat Cards with Flush Semantic Top Accents & Soft Tints */
                        .fi-wi-stats-overview-stat {
                            position: relative !important;
                            border-radius: 16px !important;
                            border: 1px solid var(--djpb-border) !important;
                            box-shadow: 0 4px 14px -4px rgba(11, 42, 74, 0.08) !important;
                            transition: transform 0.16s ease, box-shadow 0.16s ease !important;
                            overflow: hidden !important;
                            padding-top: 1.25rem !important;
                        }
                        .fi-wi-stats-overview-stat::before {
                            content: "";
                            position: absolute;
                            top: 0;
                            left: 0;
                            right: 0;
                            height: 4px;
                            background: #0058A8;
                        }
                        .fi-wi-stats-overview-stat:hover {
                            transform: translateY(-2px);
                            box-shadow: 0 10px 22px -6px rgba(11, 42, 74, 0.14) !important;
                        }
                        .fi-wi-stats-overview-stat-label {
                            color: #475569 !important;
                            font-weight: 700 !important;
                            font-size: 0.78rem !important;
                        }
                        .fi-wi-stats-overview-stat-value {
                            color: #0B2A4A !important;
                            font-weight: 800 !important;
                            letter-spacing: -0.02em !important;
                        }
                        .djpb-stat-primary {
                            background: linear-gradient(160deg, #FFFFFF 50%, #EAF3FC 100%) !important;
                        }
                        .djpb-stat-primary::before {
                            background: linear-gradient(90deg, #091F3A 0%, #0058A8 100%) !important;
                        }
                        .djpb-stat-success {
                            background: linear-gradient(160deg, #FFFFFF 50%, #E8F8EF 100%) !important;
                        }
                        .djpb-stat-success::before {
                            background: linear-gradient(90deg, #007A3D 0%, #10B981 100%) !important;
                        }
                        .djpb-stat-warning {
                            background: linear-gradient(160deg, #FFFFFF 50%, #FEF6E4 100%) !important;
                        }
                        .djpb-stat-warning::before {
                            background: linear-gradient(90deg, #D97706 0%, #F8B810 100%) !important;
                        }
                        .djpb-stat-danger {
                            background: linear-gradient(160deg, #FFFFFF 50%, #FDECEC 100%) !important;
                        }
                        .djpb-stat-danger::before {
                            background: linear-gradient(90deg, #991B1B 0%, #DC2626 100%) !important;
                        }

                        /* Shared Navy-Gold Header Banner for Custom Admin Pages */
                        .djpb-page-banner {
                            background: linear-gradient(135deg, #091F3A 0%, #0E3566 56%, #0058A8 100%) !important;
                            color: #FFFFFF !important;
                            border-radius: 18px !important;
                            border: 1px solid rgba(255, 255, 255, 0.12) !important;
                            box-shadow: 0 8px 24px -8px rgba(9, 31, 58, 0.35) !important;
                            position: relative;
                            overflow: hidden;
                        }
                        .djpb-page-banner::after {
                            content: "";
                            position: absolute;
                            left: 0;
                            right: 0;
                            bottom: 0;
                            height: 3px;
                            background: linear-gradient(90deg, #F8B810 0%, rgba(248, 184, 16, 0.35) 100%);
                            pointer-events: none;
                        }

                        /* Global SVG constraint to prevent unconstrained scaling */
                        .fi-page svg, .fi-modal svg, .fi-section svg {
                            max-width: 100%;
                            flex-shrink: 0;
                        }
                    </style>
                ')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
                EnsurePasswordIsChanged::class,
            ]);
    }
}
