import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';
import { useState } from 'react';

export default function ThesisDetail({ thesis, relatedTheses }) {
    const [activeTab, setActiveTab] = useState('abstract');

    const tabs = [
        { id: 'abstract', label: 'Abstract', count: null },
        { id: 'keywords', label: 'Keywords', count: thesis.keywords?.length },
        { id: 'chapters', label: 'Chapters', count: thesis.chapters?.length },
        { id: 'references', label: 'References', count: thesis.references?.length },
    ];

    return (
        <PublicLayout>
            <Head title={thesis.title} />

            <div className="bg-gray-50 py-8">
              <div className="max-w-5xl mx-auto px-4">
                {/* Breadcrumb */}
                <nav className="text-sm text-gray-500 mb-6">
                    <Link href="/" className="hover:text-emerald-600">Home</Link>
                    <span className="mx-2">/</span>
                    <Link href={`/browse/departments/${thesis.department?.id}`} className="hover:text-emerald-600">
                        {thesis.department?.name}
                    </Link>
                    <span className="mx-2">/</span>
                    <span className="text-gray-700">Thesis</span>
                </nav>

                {/* Header */}
                <div className="relative overflow-hidden rounded-2xl border border-gray-100 bg-white p-8 shadow-sm mb-6">
                    <span className="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-emerald-600 via-emerald-400 to-lime-400" />
                    <h1 className="text-2xl md:text-3xl font-bold tracking-tight text-gray-900 mb-4 mt-1">{thesis.title}</h1>

                    <div className="flex flex-wrap items-center gap-4 text-sm text-gray-600 mb-6">
                        <span>by <strong className="text-gray-800">{thesis.author_name}</strong></span>
                        {thesis.supervisor_name && (
                            <span>Supervisor: <strong className="text-gray-800">{thesis.supervisor_name}</strong></span>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-2 mb-6">
                        <span className="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-sm font-medium">
                            {thesis.department?.name}
                        </span>
                        <span className="bg-gray-100 text-gray-600 px-3 py-1 rounded-full text-sm">
                            {thesis.academic_year}
                        </span>
                        <span className="bg-gray-100 text-gray-600 px-3 py-1 rounded-full text-sm">
                            {thesis.language === 'en' ? 'English' : 'Somali'}
                        </span>
                        <span className="bg-gray-100 text-gray-600 px-3 py-1 rounded-full text-sm">
                            {thesis.page_count} pages
                        </span>
                    </div>

                    {/* Actions */}
                    <div className="flex flex-wrap gap-3">
                        <button
                            onClick={() => {
                                const link = document.createElement('a');
                                link.href = `/thesis/${thesis.slug}/download`;
                                link.setAttribute('download', '');
                                document.body.appendChild(link);
                                link.click();
                                document.body.removeChild(link);
                            }}
                            className="bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-700 hover:to-emerald-600 text-white px-6 py-2.5 rounded-lg font-semibold text-sm shadow-lg shadow-emerald-900/20 transition flex items-center gap-2"
                        >
                            <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Download PDF
                        </button>
                    </div>
                </div>

                {/* Tabs */}
                <div className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                    <div className="flex border-b border-gray-100 overflow-x-auto">
                        {tabs.map((tab) => (
                            <button
                                key={tab.id}
                                onClick={() => setActiveTab(tab.id)}
                                className={`px-6 py-3 text-sm font-medium whitespace-nowrap transition ${
                                    activeTab === tab.id
                                        ? 'text-emerald-700 border-b-2 border-emerald-700 bg-emerald-50'
                                        : 'text-gray-500 hover:text-gray-700'
                                }`}
                            >
                                {tab.label}
                                {tab.count !== null && (
                                    <span className="ml-2 bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full text-xs">
                                        {tab.count}
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>

                    <div className="p-6">
                        {/* Abstract Tab */}
                        {activeTab === 'abstract' && (
                            <div className="prose max-w-none">
                                <p className="text-gray-700 leading-relaxed">
                                    {thesis.ai_abstract || thesis.abstract || 'No abstract available.'}
                                </p>
                            </div>
                        )}

                        {/* Keywords Tab */}
                        {activeTab === 'keywords' && (
                            <div className="flex flex-wrap gap-2">
                                {thesis.keywords?.length > 0 ? thesis.keywords.map((kw, i) => (
                                    <span key={i} className="bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1.5 rounded-full text-sm font-medium">
                                        {kw.keyword}
                                        <span className="ml-1 text-emerald-500 text-xs">
                                            {Math.round(kw.relevance_score * 100)}%
                                        </span>
                                    </span>
                                )) : (
                                    <p className="text-gray-400">No keywords extracted yet.</p>
                                )}
                            </div>
                        )}

                        {/* Chapters Tab */}
                        {activeTab === 'chapters' && (
                            <div className="space-y-2">
                                {thesis.chapters?.length > 0 ? thesis.chapters.map((ch, i) => (
                                    <div key={i} className="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
                                        <span className="bg-emerald-100 text-emerald-700 w-8 h-8 rounded-lg flex items-center justify-center text-sm font-bold flex-shrink-0">
                                            {ch.chapter_number}
                                        </span>
                                        <span className="text-gray-700">{ch.title}</span>
                                    </div>
                                )) : (
                                    <p className="text-gray-400">No chapters extracted yet.</p>
                                )}

                                {thesis.table_of_contents?.length > 0 && (
                                    <div className="mt-6 pt-4 border-t">
                                        <h4 className="font-semibold text-gray-700 mb-3">Table of Contents</h4>
                                        {thesis.table_of_contents.map((toc, i) => (
                                            <div key={i} className="flex justify-between py-1" style={{ paddingLeft: `${toc.depth * 20}px` }}>
                                                <span className="text-sm text-gray-600">{toc.title}</span>
                                                {toc.page_number && <span className="text-sm text-gray-400">p.{toc.page_number}</span>}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* References Tab */}
                        {activeTab === 'references' && (
                            <div className="space-y-3">
                                {thesis.references?.length > 0 ? thesis.references.map((ref, i) => (
                                    <div key={i} className="py-3 border-b border-gray-50 last:border-0">
                                        <div className="flex items-start gap-3">
                                            <span className="text-xs bg-gray-200 text-gray-600 rounded-full w-6 h-6 flex items-center justify-center flex-shrink-0 mt-0.5">
                                                {ref.order}
                                            </span>
                                            <div className="flex-1 min-w-0">
                                                {ref.title && <p className="text-sm font-medium text-gray-800">{ref.title}</p>}
                                                <p className="text-sm text-gray-500">
                                                    {ref.authors && <>{ref.authors}</>}
                                                    {ref.year && <> ({ref.year})</>}
                                                    {ref.source && <> — {ref.source}</>}
                                                </p>
                                                {ref.doi && (
                                                    <a href={`https://doi.org/${ref.doi}`} target="_blank" rel="noopener" className="text-xs text-emerald-600 hover:underline">
                                                        DOI: {ref.doi}
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                )) : (
                                    <p className="text-gray-400">No references extracted yet.</p>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {/* Related Theses */}
                {relatedTheses?.length > 0 && (
                    <div className="mb-8">
                        <h2 className="inline-flex items-center gap-2 text-xl font-bold tracking-tight text-gray-900 mb-4">
                            <span className="h-5 w-1 rounded-full bg-emerald-500" />
                            Related Theses
                        </h2>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            {relatedTheses.map((related) => (
                                <Link
                                    key={related.id}
                                    href={`/thesis/${related.slug}`}
                                    className="group bg-white rounded-2xl shadow-sm border border-gray-100 p-5 transition duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-emerald-900/5 hover:border-emerald-200"
                                >
                                    <h4 className="font-semibold text-gray-800 text-sm line-clamp-2 mb-2 transition group-hover:text-emerald-700">{related.title}</h4>
                                    <p className="text-xs text-gray-500">by {related.author_name}</p>
                                    {related.similarity_score && (
                                        <span className="inline-block mt-2 text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">
                                            {Math.round(related.similarity_score * 100)}% similar
                                        </span>
                                    )}
                                </Link>
                            ))}
                        </div>
                    </div>
                )}
              </div>
            </div>
        </PublicLayout>
    );
}
