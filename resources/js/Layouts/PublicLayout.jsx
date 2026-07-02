import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

const NAV_LINKS = [
    { label: 'Home', href: '/' },
    { label: 'Search', href: '/search' },
    { label: 'Browse', href: '/browse/departments' },
];

export default function PublicLayout({ children }) {
    const { url } = usePage();
    const [mobileOpen, setMobileOpen] = useState(false);

    const isActive = (href) => (href === '/' ? url === '/' : url.startsWith(href));

    return (
        <div className="flex min-h-screen flex-col bg-gray-50">
            {/* Navbar */}
            <header className="sticky top-0 z-50 border-b border-white/10 bg-gradient-to-r from-emerald-800 via-emerald-700 to-emerald-800 shadow-lg shadow-emerald-950/20 backdrop-blur supports-[backdrop-filter]:bg-emerald-800/95">
                <nav className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 items-center justify-between gap-4">
                        {/* Brand */}
                        <Link href="/" className="group flex items-center gap-3">
                            <span className="flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl shadow-sm ring-1 ring-white/40 transition group-hover:scale-105 group-hover:shadow-md">
                                <img src="/logo-mark.svg" alt="SIMAD Repository logo" className="h-full w-full object-cover" />
                            </span>
                            <span className="hidden flex-col leading-tight sm:flex">
                                <span className="text-base font-bold tracking-tight text-white">SIMAD Repository</span>
                                <span className="text-[11px] font-medium uppercase tracking-wider text-emerald-200">Thesis Archive</span>
                            </span>
                        </Link>

                        {/* Desktop nav */}
                        <div className="hidden items-center gap-1 md:flex">
                            {NAV_LINKS.map((link) => (
                                <Link
                                    key={link.href}
                                    href={link.href}
                                    className={`rounded-lg px-4 py-2 text-sm font-medium transition ${
                                        isActive(link.href)
                                            ? 'bg-white/15 text-white shadow-inner'
                                            : 'text-emerald-100 hover:bg-white/10 hover:text-white'
                                    }`}
                                >
                                    {link.label}
                                </Link>
                            ))}
                        </div>

                        {/* Right side */}
                        <div className="flex items-center gap-2">
                            <a
                                href="/admin"
                                className="hidden items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50 hover:shadow md:inline-flex"
                            >
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                Admin
                            </a>

                            {/* Mobile toggle */}
                            <button
                                type="button"
                                onClick={() => setMobileOpen((v) => !v)}
                                className="inline-flex h-10 w-10 items-center justify-center rounded-lg text-emerald-100 transition hover:bg-white/10 hover:text-white md:hidden"
                                aria-label="Toggle menu"
                                aria-expanded={mobileOpen}
                            >
                                <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                    {mobileOpen ? (
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    ) : (
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                                    )}
                                </svg>
                            </button>
                        </div>
                    </div>
                </nav>

                {/* Mobile menu */}
                {mobileOpen && (
                    <div className="border-t border-white/10 bg-emerald-800/98 px-4 pb-4 pt-2 md:hidden">
                        <div className="space-y-1">
                            {NAV_LINKS.map((link) => (
                                <Link
                                    key={link.href}
                                    href={link.href}
                                    onClick={() => setMobileOpen(false)}
                                    className={`block rounded-lg px-4 py-2.5 text-sm font-medium transition ${
                                        isActive(link.href)
                                            ? 'bg-white/15 text-white'
                                            : 'text-emerald-100 hover:bg-white/10 hover:text-white'
                                    }`}
                                >
                                    {link.label}
                                </Link>
                            ))}
                            <a
                                href="/admin"
                                className="mt-2 block rounded-lg bg-white px-4 py-2.5 text-center text-sm font-semibold text-emerald-700"
                            >
                                Admin
                            </a>
                        </div>
                    </div>
                )}
            </header>

            {/* Main Content */}
            <main className="flex-1">
                {children}
            </main>

            {/* Footer */}
            <footer className="relative bg-gray-900 text-gray-400">
                <div className="h-1 w-full bg-gradient-to-r from-emerald-600 via-emerald-400 to-lime-400" />
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="grid gap-10 md:grid-cols-[1.5fr_1fr_1fr]">
                        <div>
                            <div className="flex items-center gap-3">
                                <span className="flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl shadow-lg shadow-emerald-900/40">
                                    <img src="/logo-mark.svg" alt="SIMAD Repository logo" className="h-full w-full object-cover" />
                                </span>
                                <div className="flex flex-col leading-tight">
                                    <span className="font-semibold text-gray-100">SIMAD University Repository</span>
                                    <span className="text-xs text-gray-500">Academic Thesis Archive</span>
                                </div>
                            </div>
                            <p className="mt-4 max-w-sm text-sm leading-6 text-gray-500">
                                Discover, preserve, and explore academic research from SIMAD University — all in one public portal.
                            </p>
                        </div>

                        <div>
                            <h3 className="text-xs font-semibold uppercase tracking-wider text-gray-300">Explore</h3>
                            <ul className="mt-4 space-y-3 text-sm">
                                {NAV_LINKS.map((link) => (
                                    <li key={link.href}>
                                        <Link href={link.href} className="text-gray-400 transition hover:text-emerald-400">
                                            {link.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div>
                            <h3 className="text-xs font-semibold uppercase tracking-wider text-gray-300">Access</h3>
                            <ul className="mt-4 space-y-3 text-sm">
                                <li>
                                    <a href="/admin" className="text-gray-400 transition hover:text-emerald-400">Admin Portal</a>
                                </li>
                                <li>
                                    <Link href="/search" className="text-gray-400 transition hover:text-emerald-400">Search Theses</Link>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div className="mt-10 flex flex-col items-center justify-between gap-3 border-t border-gray-800 pt-6 text-sm sm:flex-row">
                        <p>&copy; {new Date().getFullYear()} SIMAD University. All rights reserved.</p>
                        <p className="text-gray-500">Built for academic excellence.</p>
                    </div>
                </div>
            </footer>
        </div>
    );
}
