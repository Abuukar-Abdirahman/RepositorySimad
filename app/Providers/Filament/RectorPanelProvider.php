<?php

namespace App\Providers\Filament;

use App\Filament\Rector\Pages\RectorDashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Executive panel for the University Rector.
 *
 * A standalone Filament panel mounted at /rector with its own login. Only users
 * whose role is RECTOR may enter (enforced in User::canAccessPanel), and the
 * rector cannot reach the operational /admin panel — so signing in always lands
 * them on the read-only executive dashboard and nothing else.
 */
class RectorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('rector')
            ->path('rector')
            ->login(\App\Filament\Auth\Login::class)
            ->brandName('SIMAD · Office of the Rector')
            ->brandLogo('/logo-mark.svg')
            ->darkModeBrandLogo('/logo-mark.svg')
            ->brandLogoHeight('2.4rem')
            ->favicon('/logo-mark.svg')
            ->colors([
                'primary' => Color::Emerald,
                'danger' => Color::Red,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'info' => Color::Sky,
            ])
            // Branded full-screen loader, identical to the admin panel so the two
            // experiences feel like one product.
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
                        #app-loader .app-loader-box { position: relative; width: 96px; height: 96px; display: flex; align-items: center; justify-content: center; }
                        #app-loader .app-loader-ring { position: absolute; inset: 0; border-radius: 50%; border: 3px solid rgba(14,138,74,.18); border-top-color: #0E8A4A; animation: appspin .9s linear infinite; }
                        #app-loader .app-loader-logo { width: 58px; height: 58px; border-radius: 13px; box-shadow: 0 8px 22px rgba(16,185,129,.35); animation: apppulse 1.4s ease-in-out infinite; }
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
                            if (!window.__simLoaderInit) {
                                window.__simLoaderInit = true;
                                window.addEventListener('load', hide);
                                document.addEventListener('livewire:navigate', show);
                                document.addEventListener('livewire:navigating', show);
                                document.addEventListener('livewire:navigated', hide);
                            }
                            if (document.readyState === 'complete') { hide(); }
                            setTimeout(hide, 8000);
                        })();
                    </script>
                HTML)
            )
            // Split-screen auth styling + a rector-specific brand hero.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .fi-simple-layout { display: flex; flex-direction: row; align-items: stretch; min-height: 100vh; }
                        html.dark .fi-simple-layout { background: #02100a !important; }
                        html:not(.dark) .fi-simple-layout { background: #eef3f0 !important; }

                        .simad-hero {
                            position: relative; flex: 1 1 52%; display: flex; flex-direction: column;
                            justify-content: space-between; padding: 3.5rem; overflow: hidden; color: #e7fff3;
                            background:
                                radial-gradient(900px 480px at 8% -10%, rgba(16,185,129,.45), transparent 58%),
                                radial-gradient(820px 520px at 110% 115%, rgba(6,95,70,.55), transparent 55%),
                                linear-gradient(155deg, #053024 0%, #04221b 45%, #021a2e 100%);
                        }
                        .simad-hero::before {
                            content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .5;
                            background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
                            background-size: 46px 46px;
                            -webkit-mask-image: radial-gradient(80% 80% at 30% 20%, #000, transparent);
                            mask-image: radial-gradient(80% 80% at 30% 20%, #000, transparent);
                        }
                        .simad-hero > * { position: relative; z-index: 1; }
                        .simad-hero-brand { display: flex; align-items: center; gap: .85rem; }
                        .simad-hero-brand img { height: 42px; width: 42px; border-radius: 12px; box-shadow: 0 8px 18px rgba(16,185,129,.4); }
                        .simad-hero-brand b { display: block; font-size: 1rem; font-weight: 700; color: #fff; line-height: 1.2; }
                        .simad-hero-brand span { font-size: .72rem; letter-spacing: .07em; text-transform: uppercase; color: #8ee9c0; }
                        .simad-hero-pill { display: inline-flex; align-items: center; gap: .45rem; align-self: flex-start; padding: .4rem .85rem; border-radius: 999px; font-size: .78rem; font-weight: 600; color: #bff6dd; background: rgba(16,185,129,.12); border: 1px solid rgba(52,211,153,.3); }
                        .simad-hero h2 { font-size: 2.4rem; line-height: 1.12; font-weight: 800; color: #fff; margin: 1.1rem 0 0; letter-spacing: -.02em; max-width: 32rem; }
                        .simad-hero h2 em { font-style: normal; color: #34d399; }
                        .simad-hero p { margin-top: 1rem; max-width: 30rem; color: #a7d8c6; line-height: 1.6; font-size: .97rem; }
                        .simad-hero-foot { font-size: .76rem; color: #6fae97; }

                        .fi-simple-layout .fi-simple-main-ctn { flex: 1 1 48%; display: flex; align-items: center; justify-content: center; padding: 2.5rem 1.5rem; }
                        html.dark .fi-simple-main-ctn { background: radial-gradient(700px 480px at 70% 30%, rgba(16,185,129,.08), transparent 60%), linear-gradient(180deg, #061a12 0%, #03130d 100%); }
                        html:not(.dark) .fi-simple-main-ctn { background: radial-gradient(700px 480px at 70% 30%, rgba(16,185,129,.10), transparent 60%), linear-gradient(180deg, #f4f8f6 0%, #e7efea 100%); }
                        .fi-simple-main { position: relative; overflow: hidden; width: 100%; max-width: 27rem; border-radius: 1.4rem !important; animation: fi-login-in .5s cubic-bezier(.2,.7,.3,1) both; }
                        html.dark .fi-simple-main { background: linear-gradient(165deg, rgba(28,42,36,0.96), rgba(17,27,23,0.96)) !important; border: 1px solid rgba(255,255,255,0.14) !important; box-shadow: 0 1px 0 rgba(255,255,255,0.06) inset, 0 40px 80px -30px rgba(0,0,0,.85), 0 0 0 1px rgba(16,185,129,0.06) !important; }
                        html:not(.dark) .fi-simple-main { background: #ffffff !important; border: 1px solid #e2eae6 !important; box-shadow: 0 30px 60px -30px rgba(6,46,33,.25) !important; }
                        .fi-simple-main::after { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #10b981, #34d399, #0e8a4a); }
                        .fi-simple-main .fi-simple-header { align-items: flex-start; text-align: left; }
                        .fi-simple-main .fi-simple-header-heading { font-size: 1.7rem !important; font-weight: 700; }
                        .fi-simple-main .fi-logo { display: none; }
                        @keyframes fi-login-in { from { opacity: 0; transform: translateY(14px) scale(.985); } to { opacity: 1; transform: none; } }
                        @media (max-width: 900px) { .fi-simple-layout { flex-direction: column; } .simad-hero { display: none; } }
                    </style>
                    HTML),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <aside class="simad-hero">
                        <div class="simad-hero-brand">
                            <img src="/logo-mark.svg" alt="SIMAD University logo">
                            <div>
                                <b>SIMAD University</b>
                                <span>Office of the Rector</span>
                            </div>
                        </div>
                        <div>
                            <span class="simad-hero-pill">✦ Executive overview</span>
                            <h2>The whole university's research output, <em>at a glance.</em></h2>
                            <p>A live, read-only view of theses across all nine faculties — growth trends, faculty performance, and the most active departments.</p>
                        </div>
                        <div class="simad-hero-foot">&copy; SIMAD University &middot; Research Repository</div>
                    </aside>
                    HTML),
            )
            ->discoverPages(in: app_path('Filament/Rector/Pages'), for: 'App\Filament\Rector\Pages')
            ->pages([
                RectorDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Rector/Widgets'), for: 'App\Filament\Rector\Widgets')
            // Single-page panel: drop the empty left sidebar, use the top bar for
            // navigation and let the dashboard fill the full screen width.
            ->topNavigation()
            ->maxContentWidth(Width::Full)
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
            ]);
    }
}
