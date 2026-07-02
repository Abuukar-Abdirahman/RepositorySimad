<?php

namespace App\Providers\Filament;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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
            ->path('admin')
            ->login(\App\Filament\Auth\Login::class)
            ->brandName('SIMAD Repository')
            ->brandLogo('/logo-mark.svg')
            ->darkModeBrandLogo('/logo-mark.svg')
            ->brandLogoHeight('2.4rem')
            ->favicon('/logo-mark.svg')
            // Branded full-screen loader shown on a full refresh and on every
            // SPA (wire:navigate) move between sidebar pages. The script lives in
            // the body but registers its listeners on `document` once, so they
            // survive Livewire page swaps even though the markup is re-rendered.
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        #app-loader {
                            position: fixed; inset: 0; z-index: 99999;
                            display: flex; align-items: center; justify-content: center;
                            transition: opacity .25s ease;
                        }
                        html:not(.dark) #app-loader { background: #eef3f0; }
                        html.dark #app-loader { background: #02100a; }
                        #app-loader.is-hidden { opacity: 0; pointer-events: none; }
                        #app-loader .app-loader-box {
                            position: relative; width: 96px; height: 96px;
                            display: flex; align-items: center; justify-content: center;
                        }
                        #app-loader .app-loader-ring {
                            position: absolute; inset: 0; border-radius: 50%;
                            border: 3px solid rgba(14,138,74,.18); border-top-color: #0E8A4A;
                            animation: appspin .9s linear infinite;
                        }
                        #app-loader .app-loader-logo {
                            width: 58px; height: 58px; border-radius: 13px;
                            box-shadow: 0 8px 22px rgba(16,185,129,.35);
                            animation: apppulse 1.4s ease-in-out infinite;
                        }
                        @keyframes appspin { to { transform: rotate(360deg); } }
                        @keyframes apppulse { 0%,100% { transform: scale(1); opacity: 1; } 50% { transform: scale(.88); opacity: .7; } }
                    </style>

                    <div id="app-loader" aria-hidden="true">
                        <div class="app-loader-box">
                            <div class="app-loader-ring"></div>
                            <img src="/logo-mark.svg" alt="" class="app-loader-logo">
                        </div>
                    </div>

                    <script>
                        (function () {
                            var hide = function () { var el = document.getElementById('app-loader'); if (el) el.classList.add('is-hidden'); };
                            var show = function () { var el = document.getElementById('app-loader'); if (el) el.classList.remove('is-hidden'); };

                            // Register the document-level listeners once; they persist
                            // across wire:navigate swaps even after this script is removed.
                            if (!window.__simLoaderInit) {
                                window.__simLoaderInit = true;
                                window.addEventListener('load', hide);
                                document.addEventListener('livewire:navigate', show);
                                document.addEventListener('livewire:navigating', show);
                                document.addEventListener('livewire:navigated', hide);
                            }

                            // Hide the freshly-rendered overlay once this page settles,
                            // and as a safety net if no event fires.
                            if (document.readyState === 'complete') { hide(); }
                            setTimeout(hide, 8000);
                        })();
                    </script>
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        /* Filled buttons → a subtle gradient built from each button's
                           own colour, so primary (emerald) buttons read as green. */
                        .fi-btn.fi-color:not(.fi-outlined):not(.fi-link):not(label) {
                            background-image: linear-gradient(135deg,
                                color-mix(in srgb, var(--bg), white 12%),
                                color-mix(in srgb, var(--bg), black 22%)) !important;
                            border-color: transparent !important;
                        }
                        .fi-btn.fi-color:not(.fi-outlined):not(.fi-link):not(label):hover {
                            background-image: linear-gradient(135deg,
                                color-mix(in srgb, var(--bg), white 4%),
                                color-mix(in srgb, var(--bg), black 32%)) !important;
                        }
                        .dark .fi-btn.fi-color:not(.fi-outlined):not(.fi-link):not(label) {
                            background-image: linear-gradient(135deg,
                                color-mix(in srgb, var(--dark-bg), white 10%),
                                color-mix(in srgb, var(--dark-bg), black 25%)) !important;
                        }

                        /* ══ Modern split-screen auth (login / password reset) ══ */
                        .fi-simple-layout {
                            display: flex;
                            flex-direction: row;
                            align-items: stretch;
                            min-height: 100vh;
                        }
                        html.dark .fi-simple-layout { background: #02100a !important; }
                        html:not(.dark) .fi-simple-layout { background: #eef3f0 !important; }

                        /* theme toggle button (fixed, over the form column) */
                        .simad-theme-toggle {
                            position: fixed; top: 1.25rem; right: 1.5rem; z-index: 60;
                            width: 42px; height: 42px; display: flex; align-items: center; justify-content: center;
                            border-radius: 11px; cursor: pointer; border: 1px solid; transition: all .2s ease;
                        }
                        html.dark .simad-theme-toggle { background: rgba(255,255,255,.06); border-color: rgba(255,255,255,.16); color: #cdeede; }
                        html.dark .simad-theme-toggle:hover { background: rgba(255,255,255,.12); }
                        html:not(.dark) .simad-theme-toggle { background: #fff; border-color: #d6e2dc; color: #0f5132; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
                        html:not(.dark) .simad-theme-toggle:hover { background: #f3f8f5; }
                        .simad-theme-toggle svg { width: 20px; height: 20px; }
                        .simad-theme-toggle .simad-icon-sun { display: none; }
                        .simad-theme-toggle .simad-icon-moon { display: block; }
                        .simad-theme-toggle.is-dark .simad-icon-sun { display: block; }
                        .simad-theme-toggle.is-dark .simad-icon-moon { display: none; }

                        /* ── LEFT: brand hero (injected via SIMPLE_LAYOUT_START) ── */
                        .simad-hero {
                            position: relative;
                            flex: 1 1 52%;
                            display: flex;
                            flex-direction: column;
                            justify-content: space-between;
                            padding: 3.5rem;
                            overflow: hidden;
                            color: #e7fff3;
                            background:
                                radial-gradient(900px 480px at 8% -10%, rgba(16,185,129,.45), transparent 58%),
                                radial-gradient(820px 520px at 110% 115%, rgba(6,95,70,.55), transparent 55%),
                                linear-gradient(155deg, #053024 0%, #04221b 45%, #021a2e 100%);
                        }
                        .simad-hero::before {
                            content: '';
                            position: absolute; inset: 0; pointer-events: none; opacity: .5;
                            background-image:
                                linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                                linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
                            background-size: 46px 46px;
                            -webkit-mask-image: radial-gradient(80% 80% at 30% 20%, #000, transparent);
                            mask-image: radial-gradient(80% 80% at 30% 20%, #000, transparent);
                        }
                        .simad-hero > * { position: relative; z-index: 1; }
                        .simad-hero-brand { display: flex; align-items: center; gap: .85rem; }
                        .simad-hero-brand img { height: 42px; width: 42px; border-radius: 12px; box-shadow: 0 8px 18px rgba(16,185,129,.4); }
                        .simad-hero-brand b { display: block; font-size: 1rem; font-weight: 700; color: #fff; line-height: 1.2; }
                        .simad-hero-brand span { font-size: .72rem; letter-spacing: .07em; text-transform: uppercase; color: #8ee9c0; }
                        .simad-hero-pill {
                            display: inline-flex; align-items: center; gap: .45rem; align-self: flex-start;
                            padding: .4rem .85rem; border-radius: 999px; font-size: .78rem; font-weight: 600;
                            color: #bff6dd; background: rgba(16,185,129,.12); border: 1px solid rgba(52,211,153,.3);
                        }
                        .simad-hero h2 {
                            font-size: 2.4rem; line-height: 1.12; font-weight: 800; color: #fff;
                            margin: 1.1rem 0 0; letter-spacing: -.02em; max-width: 32rem;
                        }
                        .simad-hero h2 em { font-style: normal; color: #34d399; }
                        .simad-hero p { margin-top: 1rem; max-width: 30rem; color: #a7d8c6; line-height: 1.6; font-size: .97rem; }
                        .simad-hero-stats { display: flex; gap: 2.2rem; margin-top: 2rem; flex-wrap: wrap; }
                        .simad-hero-stats div { border-left: 2px solid rgba(52,211,153,.4); padding-left: .9rem; }
                        .simad-hero-stats b { display: block; font-size: 1.5rem; font-weight: 800; color: #fff; }
                        .simad-hero-stats span { font-size: .78rem; color: #8fc7b3; }
                        .simad-hero-foot { font-size: .76rem; color: #6fae97; }

                        /* ── RIGHT: form column (existing card container) ── */
                        .fi-simple-layout .fi-simple-main-ctn {
                            flex: 1 1 48%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            padding: 2.5rem 1.5rem;
                        }
                        html.dark .fi-simple-main-ctn {
                            background:
                                radial-gradient(700px 480px at 70% 30%, rgba(16,185,129,.08), transparent 60%),
                                linear-gradient(180deg, #061a12 0%, #03130d 100%);
                        }
                        html:not(.dark) .fi-simple-main-ctn {
                            background:
                                radial-gradient(700px 480px at 70% 30%, rgba(16,185,129,.10), transparent 60%),
                                linear-gradient(180deg, #f4f8f6 0%, #e7efea 100%);
                        }

                        .fi-simple-main {
                            position: relative;
                            overflow: hidden;
                            width: 100%;
                            max-width: 27rem;
                            border-radius: 1.4rem !important;
                            animation: fi-login-in .5s cubic-bezier(.2,.7,.3,1) both;
                        }
                        /* dark glass card */
                        html.dark .fi-simple-main {
                            background: linear-gradient(165deg, rgba(28,42,36,0.96), rgba(17,27,23,0.96)) !important;
                            border: 1px solid rgba(255,255,255,0.14) !important;
                            box-shadow:
                                0 1px 0 rgba(255,255,255,0.06) inset,
                                0 40px 80px -30px rgba(0,0,0,.85),
                                0 0 0 1px rgba(16,185,129,0.06) !important;
                        }
                        /* light card */
                        html:not(.dark) .fi-simple-main {
                            background: #ffffff !important;
                            border: 1px solid #e2eae6 !important;
                            box-shadow: 0 30px 60px -30px rgba(6,46,33,.25) !important;
                        }
                        /* emerald accent edge along the top of the card (both themes) */
                        .fi-simple-main::after {
                            content: '';
                            position: absolute; inset: 0 0 auto 0; height: 3px;
                            background: linear-gradient(90deg, #10b981, #34d399, #0e8a4a);
                        }
                        /* left-aligned header */
                        .fi-simple-main .fi-simple-header { align-items: flex-start; text-align: left; }
                        .fi-simple-main .fi-simple-header-heading { font-size: 1.7rem !important; font-weight: 700; }
                        .fi-simple-main .fi-logo { display: none; }
                        .fi-simple-main .fi-link { color: #10b981 !important; }
                        .fi-simple-main .fi-checkbox-input:checked { background-color: #10b981 !important; border-color: #10b981 !important; }

                        /* DARK-mode text/inputs (light on the dark glass card) */
                        html.dark .fi-simple-main .fi-simple-header-heading { color: #f6fbf9 !important; }
                        html.dark .fi-simple-main .fi-simple-header-subheading { color: #a9cdbe !important; }
                        html.dark .fi-simple-main label,
                        html.dark .fi-simple-main .fi-fo-field-label,
                        html.dark .fi-simple-main .fi-fo-field-label-content { color: #eef6f1 !important; font-weight: 600; }
                        html.dark .fi-simple-main .fi-input-wrp {
                            background: rgba(255,255,255,0.06) !important;
                            border-color: rgba(255,255,255,0.16) !important;
                            border-radius: 0.7rem !important;
                        }
                        html.dark .fi-simple-main .fi-input-wrp:focus-within {
                            border-color: rgba(52,211,153,0.7) !important;
                            box-shadow: 0 0 0 3px rgba(16,185,129,0.18) !important;
                        }
                        html.dark .fi-simple-main .fi-input { color: #f3f7f6 !important; }
                        html.dark .fi-simple-main .fi-input::placeholder { color: rgba(226,240,234,0.45) !important; }
                        html.dark .fi-simple-main .fi-checkbox-input { border-color: rgba(255,255,255,0.3) !important; }

                        /* LIGHT-mode text/inputs (Filament defaults are fine; just emphasise labels) */
                        html:not(.dark) .fi-simple-main .fi-simple-header-heading { color: #0c241b !important; }
                        html:not(.dark) .fi-simple-main .fi-simple-header-subheading { color: #5b756a !important; }
                        html:not(.dark) .fi-simple-main label,
                        html:not(.dark) .fi-simple-main .fi-fo-field-label,
                        html:not(.dark) .fi-simple-main .fi-fo-field-label-content { color: #1f2f29 !important; font-weight: 600; }
                        html:not(.dark) .fi-simple-main .fi-input-wrp:focus-within {
                            border-color: rgba(16,185,129,0.6) !important;
                            box-shadow: 0 0 0 3px rgba(16,185,129,0.16) !important;
                        }

                        @keyframes fi-login-in {
                            from { opacity: 0; transform: translateY(14px) scale(.985); }
                            to   { opacity: 1; transform: none; }
                        }

                        /* stack on tablet/mobile: hide hero, centre the card */
                        @media (max-width: 900px) {
                            .fi-simple-layout { flex-direction: column; }
                            .simad-hero { display: none; }
                        }
                    </style>
                    HTML),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                function (): HtmlString {
                    $theses = 0;
                    $departments = 0;

                    try {
                        $theses = \App\Models\Thesis::query()->where('status', '!=', 'hidden')->count();
                        $departments = \App\Models\Department::query()->count();
                    } catch (\Throwable $e) {
                        // DB not ready (e.g. during migrate) — fall back to zeros.
                    }

                    $thesesFmt = number_format($theses);
                    $deptFmt = number_format($departments);

                    return new HtmlString(<<<HTML
                        <aside class="simad-hero">
                            <div class="simad-hero-brand">
                                <img src="/logo-mark.svg" alt="SIMAD University Research Repository logo">
                                <div>
                                    <b>SIMAD University</b>
                                    <span>Research Repository</span>
                                </div>
                            </div>

                            <div>
                                <span class="simad-hero-pill">✦ AI-powered semantic search</span>
                                <h2>The complete archive of SIMAD University thesis, <em>organized and discoverable.</em></h2>
                                <p>Find prior work by semantic similarity, not just keywords — so your literature review reflects what's actually been done.</p>
                                <div class="simad-hero-stats">
                                    <div><b>{$thesesFmt}</b><span>theses archived</span></div>
                                    <div><b>{$deptFmt}</b><span>departments</span></div>
                                    <div><b>384-d</b><span>vector index</span></div>
                                </div>
                            </div>

                            <div class="simad-hero-foot">&copy; SIMAD University &middot; Thesis Repository</div>
                        </aside>

                        <button type="button" id="simad-theme-toggle" class="simad-theme-toggle" onclick="simadToggleTheme()" aria-label="Toggle light or dark theme" title="Toggle theme">
                            <svg class="simad-icon-moon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                            <svg class="simad-icon-sun" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                        </button>

                        <script>
                            (function () {
                                function simadSyncIcon() {
                                    var dark = document.documentElement.classList.contains('dark');
                                    var btn = document.getElementById('simad-theme-toggle');
                                    if (btn) { btn.classList.toggle('is-dark', dark); }
                                }
                                window.simadToggleTheme = function () {
                                    var dark = document.documentElement.classList.toggle('dark');
                                    try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
                                    simadSyncIcon();
                                };
                                simadSyncIcon();
                                document.addEventListener('DOMContentLoaded', simadSyncIcon);
                            })();
                        </script>
                        HTML);
                },
            )
            ->colors([
                'primary' => Color::Emerald,
                'danger' => Color::Red,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'info' => Color::Sky,
            ])
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make('Thesis Management')
                    ->icon('heroicon-o-document-text'),
                \Filament\Navigation\NavigationGroup::make('University')
                    ->icon('heroicon-o-academic-cap'),
                \Filament\Navigation\NavigationGroup::make('Authentication')
                    ->icon('heroicon-o-shield-check'),
                \Filament\Navigation\NavigationGroup::make('Analytics')
                    ->icon('heroicon-o-chart-bar'),
            ])
            ->sidebarCollapsibleOnDesktop()
            // SPA navigation: sidebar links move via wire:navigate (no full
            // reload), which fires the livewire:navigate events the branded
            // #app-loader listens for — so a loader shows on every page move.
            // File routes are excluded so PDF downloads still stream normally.
            ->spa(hasPrefetching: true)
            ->spaUrlExceptions([
                '*/download',
                '*/reports/print',
                '*/reports/export',
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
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
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
