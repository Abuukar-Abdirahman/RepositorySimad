import { Head, Link, usePage } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';

export default function Dashboard({ downloads, bookmarks }) {
    const { auth } = usePage().props;

    return (
        <PublicLayout>
            <Head title="Dashboard" />

            <div className="max-w-5xl mx-auto px-4 py-12">
                <div className="mb-8">
                    <h1 className="text-3xl font-bold text-gray-800">Welcome, {auth.user.name}</h1>
                    <p className="text-gray-500 mt-1">Your thesis repository dashboard</p>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div className="bg-white rounded-xl shadow-sm border p-6">
                        <div className="flex items-center gap-4">
                            <div className="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                                <svg className="w-6 h-6 text-emerald-700" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                            </div>
                            <div>
                                <div className="text-2xl font-bold text-gray-800">{downloads.length}</div>
                                <div className="text-sm text-gray-500">Downloads</div>
                            </div>
                        </div>
                    </div>
                    <div className="bg-white rounded-xl shadow-sm border p-6">
                        <div className="flex items-center gap-4">
                            <div className="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <svg className="w-6 h-6 text-blue-700" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                                </svg>
                            </div>
                            <div>
                                <div className="text-2xl font-bold text-gray-800">{bookmarks.length}</div>
                                <div className="text-sm text-gray-500">Bookmarks</div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Recent Downloads */}
                <div className="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <h2 className="text-lg font-semibold text-gray-800 mb-4">Recent Downloads</h2>
                    {downloads.length > 0 ? (
                        <div className="space-y-3">
                            {downloads.map((dl, i) => (
                                <Link
                                    key={i}
                                    href={`/thesis/${dl.thesis?.slug}`}
                                    className="flex items-center justify-between py-3 border-b border-gray-50 last:border-0 hover:bg-gray-50 -mx-2 px-2 rounded-lg transition"
                                >
                                    <div>
                                        <p className="font-medium text-gray-800 text-sm">{dl.thesis?.title}</p>
                                        <p className="text-xs text-gray-500">by {dl.thesis?.author_name}</p>
                                    </div>
                                    <span className="text-xs text-gray-400">{dl.downloaded_at}</span>
                                </Link>
                            ))}
                        </div>
                    ) : (
                        <p className="text-gray-400 text-sm">No downloads yet. Search and download thesis papers.</p>
                    )}
                </div>

                {/* Bookmarks */}
                <div className="bg-white rounded-xl shadow-sm border p-6">
                    <h2 className="text-lg font-semibold text-gray-800 mb-4">Bookmarked Theses</h2>
                    {bookmarks.length > 0 ? (
                        <div className="space-y-3">
                            {bookmarks.map((bm, i) => (
                                <Link
                                    key={i}
                                    href={`/thesis/${bm.thesis?.slug}`}
                                    className="flex items-center justify-between py-3 border-b border-gray-50 last:border-0 hover:bg-gray-50 -mx-2 px-2 rounded-lg transition"
                                >
                                    <div>
                                        <p className="font-medium text-gray-800 text-sm">{bm.thesis?.title}</p>
                                        <p className="text-xs text-gray-500">by {bm.thesis?.author_name}</p>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    ) : (
                        <p className="text-gray-400 text-sm">No bookmarks yet. Save theses for later reading.</p>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
