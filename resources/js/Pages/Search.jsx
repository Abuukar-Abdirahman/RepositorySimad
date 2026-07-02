import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';
import SearchableSelect from '../Components/SearchableSelect';
import { useEffect, useRef, useState } from 'react';

const formatNumber = (value) => new Intl.NumberFormat().format(value || 0);

function ThesisResultCard({ thesis }) {
    return (
        <Link
            href={`/thesis/${thesis.slug}`}
            className="group relative block overflow-hidden rounded-2xl border border-gray-100 bg-white p-6 shadow-sm ring-1 ring-transparent transition duration-300 hover:-translate-y-1 hover:border-emerald-200 hover:shadow-xl hover:shadow-emerald-900/5 hover:ring-emerald-100"
        >
            <span className="absolute inset-y-0 left-0 w-1 origin-top scale-y-0 bg-gradient-to-b from-emerald-500 to-lime-400 transition-transform duration-300 group-hover:scale-y-100" />
            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="min-w-0 flex-1">
                    <div className="mb-3 flex flex-wrap items-center gap-2">
                        <span className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            {thesis.department?.name || 'Research'}
                        </span>
                        <span className="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
                            {thesis.academic_year}
                        </span>
                    </div>
                    <h3 className="text-lg font-bold leading-7 text-gray-900 transition group-hover:text-emerald-700">
                        {thesis.title}
                    </h3>
                    <p className="mt-3 text-sm text-gray-500">
                        by <span className="font-semibold text-gray-700">{thesis.author_name}</span>
                        {thesis.supervisor_name && (
                            <span className="ml-1">| Supervisor: {thesis.supervisor_name}</span>
                        )}
                    </p>
                </div>
                <span className="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-gray-50 text-emerald-700 transition group-hover:bg-emerald-100">
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </span>
            </div>

            {thesis.keywords?.length > 0 && (
                <div className="mt-4 flex flex-wrap gap-2">
                    {thesis.keywords.slice(0, 4).map((kw, i) => (
                        <span key={i} className="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                            {kw.keyword}
                        </span>
                    ))}
                </div>
            )}

            {thesis.ai_abstract && (
                <p className="mt-4 line-clamp-3 text-sm leading-6 text-gray-500">{thesis.ai_abstract}</p>
            )}
        </Link>
    );
}

export default function Search({ results, query, filters, departments, years }) {
    const [searchQuery, setSearchQuery] = useState(query || '');
    const [selectedDept, setSelectedDept] = useState(filters?.department || '');
    const [selectedYear, setSelectedYear] = useState(filters?.year || '');

    const selectedDepartment = departments.find((dept) => String(dept.id) === String(selectedDept));
    const hasSearchContext = Boolean(query || selectedDept || selectedYear);
    const resultCount = results?.length || 0;
    const resultsTitle = hasSearchContext
        ? `${formatNumber(resultCount)} thesis result${resultCount === 1 ? '' : 's'}`
        : `${formatNumber(resultCount)} available thesis result${resultCount === 1 ? '' : 's'}`;

    const doSearch = (overrides = {}) => {
        const params = {
            q: searchQuery,
            department: selectedDept,
            year: selectedYear,
            ...overrides,
        };

        Object.keys(params).forEach((key) => !params[key] && delete params[key]);
        router.get('/search', params, { preserveState: true });
    };

    const handleSearch = (e) => {
        e.preventDefault();
        doSearch();
    };

    // Live search: run automatically (debounced) as the user types.
    const isFirstRender = useRef(true);
    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }

        const handler = setTimeout(() => {
            const params = { q: searchQuery, department: selectedDept, year: selectedYear };
            Object.keys(params).forEach((key) => !params[key] && delete params[key]);
            router.get('/search', params, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, 350);

        return () => clearTimeout(handler);
    }, [searchQuery]);

    const clearFilters = () => {
        setSelectedDept('');
        setSelectedYear('');
        router.get('/search', searchQuery ? { q: searchQuery } : {}, { preserveState: true });
    };

    return (
        <PublicLayout>
            <Head title={query ? `Search: ${query}` : 'Search'} />

            <section className="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-emerald-700 text-white">
                <div className="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-24 right-0 h-80 w-80 rounded-full bg-emerald-400/10 blur-3xl" />
                <div
                    className="pointer-events-none absolute inset-0 opacity-[0.06]"
                    style={{ backgroundImage: 'radial-gradient(circle at 1px 1px, #ffffff 1px, transparent 0)', backgroundSize: '32px 32px' }}
                />
                <div className="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="grid gap-8 lg:grid-cols-[0.95fr_1.05fr] lg:items-end">
                        <div>
                            <p className="inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-emerald-100">
                                <span className="h-4 w-1 rounded-full bg-emerald-300" />
                                Repository search
                            </p>
                            <h1 className="mt-3 text-3xl font-bold sm:text-4xl">
                                {selectedDepartment ? selectedDepartment.name : 'Find thesis research faster'}
                            </h1>
                            <p className="mt-4 max-w-2xl text-sm leading-7 text-emerald-50 sm:text-base">
                                Search by topic, title, author, keywords, department, and academic year.
                            </p>
                        </div>

                        <form onSubmit={handleSearch} className="rounded-xl bg-white p-2 shadow-2xl shadow-emerald-950/20">
                            <div className="flex flex-col gap-2 sm:flex-row">
                                <label className="sr-only" htmlFor="search-page-input">Search theses</label>
                                <div className="flex flex-1 items-center gap-3 px-3 py-3">
                                    <svg className="h-5 w-5 flex-none text-emerald-700" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-5.2-5.2m0 0a7.5 7.5 0 1 0-10.6-10.6 7.5 7.5 0 0 0 10.6 10.6Z" />
                                    </svg>
                                    <input
                                        id="search-page-input"
                                        type="text"
                                        value={searchQuery}
                                        onChange={(e) => setSearchQuery(e.target.value)}
                                        placeholder="Search theses..."
                                        className="min-w-0 flex-1 text-base text-gray-800 outline-none placeholder:text-gray-400"
                                    />
                                </div>
                                <button type="submit" className="rounded-lg bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:from-emerald-700 hover:to-emerald-600">
                                    Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <section className="bg-gray-50 py-10">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid gap-6 lg:grid-cols-[280px_1fr]">
                        <aside>
                            <div className="sticky top-4 rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                <div className="mb-5 flex items-center justify-between">
                                    <h2 className="text-lg font-bold text-gray-900">Filters</h2>
                                    {(selectedDept || selectedYear) && (
                                        <button onClick={clearFilters} className="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                                            Clear
                                        </button>
                                    )}
                                </div>

                                <div className="space-y-5">
                                    <div>
                                        <label className="mb-2 block text-sm font-semibold text-gray-700">Department</label>
                                        <SearchableSelect
                                            value={selectedDept}
                                            onChange={(val) => {
                                                setSelectedDept(val);
                                                doSearch({ department: val });
                                            }}
                                            options={departments.map((d) => ({ value: d.id, label: d.name }))}
                                            placeholder="All Departments"
                                            searchPlaceholder="Search department..."
                                        />
                                    </div>

                                    <div>
                                        <label className="mb-2 block text-sm font-semibold text-gray-700">Academic Year</label>
                                        <SearchableSelect
                                            value={selectedYear}
                                            onChange={(val) => {
                                                setSelectedYear(val);
                                                doSearch({ year: val });
                                            }}
                                            options={years.map((y) => ({ value: y, label: String(y) }))}
                                            placeholder="All Years"
                                            searchPlaceholder="Search year..."
                                        />
                                    </div>
                                </div>
                            </div>
                        </aside>

                        <div className="min-w-0">
                            <div className="mb-5 rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p className="text-sm font-semibold uppercase tracking-wide text-emerald-700">Results</p>
                                        <h2 className="mt-1 text-2xl font-bold text-gray-900">
                                            {resultsTitle}
                                        </h2>
                                    </div>
                                    {query && (
                                        <span className="rounded-full bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700">
                                            "{query}"
                                        </span>
                                    )}
                                </div>
                            </div>

                            {resultCount === 0 ? (
                                <div className="rounded-xl border border-gray-100 bg-white p-10 text-center shadow-sm">
                                    <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-gray-50 text-gray-400">
                                        <svg className="h-7 w-7" fill="none" viewBox="0 0 24 24" strokeWidth={1.6} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    </div>
                                    <h3 className="mt-5 text-xl font-bold text-gray-900">No theses found</h3>
                                    <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-gray-500">
                                        Try a different keyword or adjust the department and academic year filters.
                                    </p>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    {results.map((thesis) => (
                                        <ThesisResultCard key={thesis.id} thesis={thesis} />
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
