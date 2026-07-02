import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';

const formatNumber = (value) => new Intl.NumberFormat().format(value || 0);

export default function BrowseDepartments({ departments }) {
    const totalTheses = departments.reduce((sum, dept) => sum + (dept.theses_count || 0), 0);
    const totalFaculties = new Set(departments.map((dept) => dept.faculty?.name).filter(Boolean)).size;

    return (
        <PublicLayout>
            <Head title="Browse by Department" />

            <section className="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-emerald-700 text-white">
                <div className="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-24 right-0 h-80 w-80 rounded-full bg-emerald-400/10 blur-3xl" />
                <div
                    className="pointer-events-none absolute inset-0 opacity-[0.06]"
                    style={{ backgroundImage: 'radial-gradient(circle at 1px 1px, #ffffff 1px, transparent 0)', backgroundSize: '32px 32px' }}
                />
                <div className="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                    <div className="grid gap-8 lg:grid-cols-[1fr_360px] lg:items-end">
                        <div>
                            <p className="inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-emerald-100">
                                <span className="h-4 w-1 rounded-full bg-emerald-300" />
                                Department collections
                            </p>
                            <h1 className="mt-3 max-w-3xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                                Browse thesis papers by academic department.
                            </h1>
                            <p className="mt-5 max-w-2xl text-base leading-8 text-emerald-50">
                                Explore SIMAD University research collections organized by faculty and department.
                            </p>
                        </div>

                        <div className="grid grid-cols-3 gap-3 rounded-xl border border-emerald-400/25 bg-emerald-700/50 p-4 shadow-lg shadow-emerald-950/10 backdrop-blur">
                            <div>
                                <div className="text-2xl font-bold">{formatNumber(departments.length)}</div>
                                <div className="mt-1 text-xs font-medium uppercase tracking-wide text-emerald-100">Departments</div>
                            </div>
                            <div>
                                <div className="text-2xl font-bold">{formatNumber(totalFaculties)}</div>
                                <div className="mt-1 text-xs font-medium uppercase tracking-wide text-emerald-100">Faculties</div>
                            </div>
                            <div>
                                <div className="text-2xl font-bold">{formatNumber(totalTheses)}</div>
                                <div className="mt-1 text-xs font-medium uppercase tracking-wide text-emerald-100">Theses</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section className="bg-gray-50 py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p className="inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-emerald-700">
                                <span className="h-4 w-1 rounded-full bg-emerald-500" />
                                All departments
                            </p>
                            <h2 className="mt-2 text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">Choose a collection</h2>
                        </div>
                        <Link
                            href="/search"
                            className="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50"
                        >
                            Search repository
                            <svg className="ml-2 h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </Link>
                    </div>

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {departments.map((dept) => (
                            <Link
                                key={dept.id}
                                href={`/browse/departments/${dept.id}`}
                                className="group relative flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white p-6 shadow-sm ring-1 ring-transparent transition duration-300 hover:-translate-y-1.5 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-900/5 hover:ring-emerald-100"
                            >
                                <span className="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-gradient-to-r from-emerald-500 to-lime-400 transition-transform duration-300 group-hover:scale-x-100" />
                                <div className="flex items-start justify-between gap-5">
                                    <div className="min-w-0">
                                        <p className="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                                            {dept.faculty?.name || 'Faculty'}
                                        </p>
                                        <h3 className="mt-2 text-lg font-bold leading-7 text-gray-900 transition group-hover:text-emerald-700">
                                            {dept.name}
                                        </h3>
                                    </div>
                                    <div className="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-emerald-50 text-lg font-bold text-emerald-700 transition group-hover:bg-emerald-600 group-hover:text-white">
                                        {formatNumber(dept.theses_count)}
                                    </div>
                                </div>

                                <div className="mt-6 flex items-center justify-between border-t border-gray-100 pt-4">
                                    <span className="text-sm font-medium text-gray-500">
                                        {formatNumber(dept.theses_count)} thesis paper{dept.theses_count === 1 ? '' : 's'}
                                    </span>
                                    <span className="flex items-center text-sm font-semibold text-emerald-700">
                                        Browse
                                        <svg className="ml-2 h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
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
