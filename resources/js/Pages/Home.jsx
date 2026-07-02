import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';
import { useState } from 'react';

const formatNumber = (value) => new Intl.NumberFormat().format(value || 0);

function StatItem({ label, value }) {
    return (
        <div className="min-w-0 px-5 first:pl-0 last:pr-0">
            <div className="text-2xl font-bold text-white sm:text-3xl">{formatNumber(value)}</div>
            <div className="mt-1 text-xs font-medium uppercase tracking-wide text-emerald-100">{label}</div>
        </div>
    );
}

function SectionHeader({ eyebrow, title, actionHref, actionLabel }) {
    return (
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p className="inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-emerald-700">
                    <span className="h-4 w-1 rounded-full bg-emerald-500" />
                    {eyebrow}
                </p>
                <h2 className="mt-2 text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">{title}</h2>
            </div>
            {actionHref && (
                <Link
                    href={actionHref}
                    className="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50"
                >
                    {actionLabel}
                    <svg className="ml-2 h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </Link>
            )}
        </div>
    );
}

export default function Home({ stats, recentTheses, departments }) {
    const [query, setQuery] = useState('');

    const handleSearch = (e) => {
        e.preventDefault();
        if (query.trim()) {
            router.get('/search', { q: query });
        }
    };

    const featuredDepartments = departments.slice(0, 8);

    return (
        <PublicLayout>
            <Head title="Home" />

            <section className="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-emerald-700 text-white">
                {/* decorative glows */}
                <div className="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-32 right-0 h-[28rem] w-[28rem] rounded-full bg-emerald-400/10 blur-3xl" />
                <div
                    className="pointer-events-none absolute inset-0 opacity-[0.07]"
                    style={{
                        backgroundImage: 'radial-gradient(circle at 1px 1px, #ffffff 1px, transparent 0)',
                        backgroundSize: '32px 32px',
                    }}
                />
                <div className="relative mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:py-20">
                    <div className="flex flex-col justify-center">
                        <div className="mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-emerald-400/40 bg-emerald-700/60 px-4 py-1.5 text-sm font-medium text-emerald-50 backdrop-blur">
                            <span className="relative flex h-2 w-2">
                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75" />
                                <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-300" />
                            </span>
                            SIMAD University Research Repository
                        </div>
                        <h1 className="max-w-3xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                            Discover, preserve, and explore{' '}
                            <span className="bg-gradient-to-r from-emerald-200 to-lime-200 bg-clip-text text-transparent">
                                academic research.
                            </span>
                        </h1>
                        <p className="mt-5 max-w-2xl text-base leading-8 text-emerald-50 sm:text-lg">
                            Search active thesis papers by title, author, department, academic year, or research keywords.
                        </p>

                        <form onSubmit={handleSearch} className="mt-8 max-w-3xl">
                            <div className="flex flex-col overflow-hidden rounded-xl bg-white shadow-2xl shadow-emerald-950/20 ring-1 ring-white/20 sm:flex-row">
                                <label className="sr-only" htmlFor="home-search">Search theses</label>
                                <div className="flex flex-1 items-center gap-3 px-5 py-4">
                                    <svg className="h-5 w-5 flex-none text-emerald-700" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-5.2-5.2m0 0a7.5 7.5 0 1 0-10.6-10.6 7.5 7.5 0 0 0 10.6 10.6Z" />
                                    </svg>
                                    <input
                                        id="home-search"
                                        type="text"
                                        value={query}
                                        onChange={(e) => setQuery(e.target.value)}
                                        placeholder="Search by topic, title, author, keyword..."
                                        className="min-w-0 flex-1 text-base text-gray-800 outline-none placeholder:text-gray-400"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 text-sm font-bold text-white transition hover:from-emerald-700 hover:to-emerald-600 sm:px-8"
                                >
                                    Search Repository
                                </button>
                            </div>
                        </form>

                        <div className="mt-8 grid grid-cols-3 divide-x divide-emerald-400/25 rounded-xl border border-emerald-400/25 bg-emerald-700/50 p-5 shadow-lg shadow-emerald-950/10 backdrop-blur">
                            <StatItem label="Theses" value={stats.theses} />
                            <StatItem label="Departments" value={stats.departments} />
                            <StatItem label="Downloads" value={stats.downloads} />
                        </div>
                    </div>

                    <div className="relative mt-2 block min-h-[360px] sm:min-h-[420px] lg:mt-0 lg:min-h-[460px]">
                        <div className="absolute inset-0 rounded-2xl border border-emerald-400/30 bg-emerald-700/50 shadow-2xl shadow-emerald-950/20" />
                        <div className="absolute inset-x-6 bottom-16 top-6 overflow-hidden rounded-xl bg-white shadow-xl sm:inset-x-8 sm:top-8">
                            <div className="flex h-full w-full items-center justify-center overflow-hidden bg-emerald-50">
                                <img src="/IML.png" alt="SIMAD University logo" className="h-full w-full object-cover" />
                            </div>
                        </div>
                        <div className="absolute bottom-8 left-8 right-8 rounded-xl bg-gray-900 p-5 text-white shadow-xl sm:left-14 sm:right-14">
                            <p className="text-sm font-semibold text-emerald-200">Research made easier</p>
                            <p className="mt-2 text-sm leading-6 text-gray-300">
                                Browse departments, inspect abstracts, and download available thesis documents from one public portal.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section className="bg-gray-50 py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <SectionHeader
                        eyebrow="Latest uploads"
                        title="Recent theses"
                        actionHref="/search"
                        actionLabel="View all theses"
                    />

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {recentTheses.map((thesis) => (
                            <Link
                                key={thesis.id}
                                href={`/thesis/${thesis.slug}`}
                                className="group relative flex min-h-[250px] flex-col justify-between overflow-hidden rounded-2xl border border-gray-100 bg-white p-6 shadow-sm ring-1 ring-transparent transition duration-300 hover:-translate-y-1.5 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-900/5 hover:ring-emerald-100"
                            >
                                <span className="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-gradient-to-r from-emerald-500 to-lime-400 transition-transform duration-300 group-hover:scale-x-100" />
                                <div>
                                    <div className="mb-4 flex items-center justify-between gap-3">
                                        <span className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            {thesis.department?.name || 'Research'}
                                        </span>
                                        <span className="text-xs font-medium text-gray-500">{thesis.academic_year}</span>
                                    </div>
                                    <h3 className="line-clamp-3 text-lg font-bold leading-7 text-gray-900 transition group-hover:text-emerald-700">
                                        {thesis.title}
                                    </h3>
                                    <p className="mt-3 text-sm font-medium text-gray-500">by {thesis.author_name}</p>
                                    {thesis.ai_abstract && (
                                        <p className="mt-4 line-clamp-3 text-sm leading-6 text-gray-500">
                                            {thesis.ai_abstract}
                                        </p>
                                    )}
                                </div>
                                <div className="mt-6 flex items-center justify-between border-t border-gray-100 pt-4">
                                    <span className="text-sm font-semibold text-emerald-700">Open thesis</span>
                                    <span className="rounded-full bg-gray-50 p-2 text-emerald-700 transition group-hover:bg-emerald-100">
                                        <svg className="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            <section className="bg-white py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <SectionHeader
                        eyebrow="Browse collections"
                        title="Explore by department"
                        actionHref="/browse/departments"
                        actionLabel="All departments"
                    />

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {featuredDepartments.map((dept) => (
                            <Link
                                key={dept.id}
                                href={`/browse/departments/${dept.id}`}
                                className="group rounded-2xl border border-gray-100 bg-gray-50 p-5 transition duration-300 hover:-translate-y-1 hover:border-emerald-200 hover:bg-white hover:shadow-lg hover:shadow-emerald-900/5"
                            >
                                <div className="flex items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold text-gray-900 group-hover:text-emerald-700">{dept.name}</p>
                                        <p className="mt-2 text-sm text-gray-500">{formatNumber(dept.theses_count)} thesis papers</p>
                                    </div>
                                    <span className="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-white text-sm font-bold text-emerald-700 shadow-sm ring-1 ring-gray-100 transition group-hover:bg-emerald-600 group-hover:text-white group-hover:ring-emerald-600">
                                        {dept.theses_count}
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
