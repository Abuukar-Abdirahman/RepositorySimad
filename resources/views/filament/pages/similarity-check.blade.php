<x-filament-panels::page>
    @php
        // Colour palette per band — works in light & dark.
        $bandStyles = [
            'green'  => ['badge' => 'background:#16A34A;color:#fff;', 'bar' => '#16A34A', 'card' => 'border-left:4px solid #16A34A;', 'label' => 'Normal'],
            'orange' => ['badge' => 'background:#EA580C;color:#fff;', 'bar' => '#EA580C', 'card' => 'border-left:4px solid #EA580C;', 'label' => 'Related'],
            'red'    => ['badge' => 'background:#DC2626;color:#fff;', 'bar' => '#DC2626', 'card' => 'border-left:4px solid #DC2626;', 'label' => 'High / Danger'],
        ];
    @endphp

    {{-- Theme-aware surfaces (opaque in BOTH light & dark — Filament toggles
         `.dark` on <html>). Inline Tailwind bg utilities aren't in Filament's
         CSS bundle, so we define explicit colours here to avoid a see-through
         modal. --}}
    <style>
        .sc-panel   { background:#ffffff; color:#111827; border:1px solid #e5e7eb; }
        .dark .sc-panel   { background:#1f2937; color:#f3f4f6; border-color:#374151; }
        .sc-card    { background:#f9fafb; color:#111827; }
        .dark .sc-card    { background:#111827; color:#f3f4f6; }
        .sc-muted   { color:#6b7280; }
        .dark .sc-muted   { color:#9ca3af; }
        .sc-divider { border-color:#e5e7eb !important; }
        .dark .sc-divider { border-color:#374151 !important; }
        @keyframes scspin { to { transform:rotate(360deg); } }
        @keyframes scpulse { 0%,100% { transform:scale(1);opacity:1; } 50% { transform:scale(.88);opacity:.7; } }
        .sc-dropzone {
            border:2px dashed #cbd5e1; border-radius:12px; padding:24px 20px;
            display:flex; flex-direction:column; align-items:center; text-align:center; gap:6px;
            background:rgba(127,127,127,.03); transition:border-color .15s ease, background .15s ease;
        }
        .dark .sc-dropzone { border-color:#3f4b5b; }
        .sc-dropzone.is-drag, .sc-dropzone.has-file { border-color:#0E8A4A; background:rgba(14,138,74,.08); }
        .sc-dropzone .sc-dz-icon {
            width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center;
            background:rgba(14,138,74,.12); color:#0E8A4A;
        }
        .sc-dropzone .sc-dz-icon svg { width:26px; height:26px; }
        .sc-dropzone .sc-dz-title { font-weight:600; font-size:.9rem; }
        .sc-dropzone.has-file .sc-dz-title { color:#0E8A4A; }
        [x-cloak] { display:none !important; }
        @media (max-width: 640px) {
            .sc-submit { width:100%; justify-content:center; }
        }
    </style>

    {{-- ── Upload form ──────────────────────────────────────────────── --}}
    <x-filament::section icon="heroicon-o-document-magnifying-glass">
        <x-slot name="heading">Check a document against the repository</x-slot>
        <x-slot name="description">
            Upload a PDF. Its text (abstract and chapters) is compared against every thesis that has a stored PDF.
            Score bands: <strong style="color:#16A34A;">0–20% normal</strong> ·
            <strong style="color:#EA580C;">20–40% related</strong> ·
            <strong style="color:#DC2626;">40–100% high similarity</strong>.
        </x-slot>

        <form wire:submit="runCheck">
            <div style="display:flex;flex-direction:column;gap:1rem;">
                <label style="display:block;font-weight:600;font-size:.8125rem;">PDF document</label>

                <div style="position:relative;margin-top:-.5rem;"
                     x-data="{ name: '', drag: false }"
                     x-on:dragover.prevent="drag = true"
                     x-on:dragleave.prevent="drag = false"
                     x-on:drop="drag = false">
                    <input type="file" wire:model="document" accept="application/pdf"
                           x-on:change="name = $event.target.files[0]?.name || ''"
                           style="position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;z-index:2;" />
                    <div class="sc-dropzone" :class="{ 'is-drag': drag, 'has-file': name }">
                        <div class="sc-dz-icon">
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                        </div>
                        <div class="sc-dz-title" x-text="name || 'Choose a PDF or drag it here'"></div>
                        <div class="sc-muted" style="font-size:.78rem;" x-show="!name">PDF only · up to 50 MB</div>
                        <div class="sc-muted" style="font-size:.78rem;" x-show="name" x-cloak>Click to choose a different file</div>
                    </div>
                </div>

                @error('document')
                    <p style="color:#DC2626;font-size:.8125rem;margin-top:-.5rem;">{{ $message }}</p>
                @enderror

                {{-- footer: status on the left, action aligned right --}}
                <div class="sc-divider" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;border-top:1px solid;padding-top:1rem;">
                    <div class="sc-muted" style="font-size:.8125rem;min-height:1.25rem;">
                        <span wire:loading wire:target="document">Uploading…</span>
                        <span wire:loading wire:target="runCheck">Comparing against stored theses…</span>
                    </div>
                    <x-filament::button type="submit" size="lg" icon="heroicon-o-magnifying-glass"
                                        wire:loading.attr="disabled" wire:target="runCheck,document"
                                        class="sc-submit">
                        <span wire:loading.remove wire:target="runCheck">Check Similarity</span>
                        <span wire:loading wire:target="runCheck">Checking…</span>
                    </x-filament::button>
                </div>
            </div>
        </form>
    </x-filament::section>

    {{-- ── Results ──────────────────────────────────────────────────── --}}
    @if ($checked)
        <x-filament::section icon="heroicon-o-list-bullet" class="fi-mt-6" style="margin-top:1.5rem;">
            <x-slot name="heading">Results ({{ count($results) }})</x-slot>
            <x-slot name="description">Highest similarity first. Click “View Similarity” to see the matching passages.</x-slot>

            @if (empty($results))
                <p style="color:#16A34A;font-weight:600;">No similar theses found — this topic looks fresh.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:.75rem;">
                    @foreach ($results as $row)
                        @php $bs = $bandStyles[$row['band']]; @endphp
                        <div style="border-radius:8px;padding:14px 16px;background:rgba(127,127,127,.06);{{ $bs['card'] }}">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
                                <div style="flex:1;min-width:220px;">
                                    <div style="font-weight:600;font-size:.95rem;">{{ $row['title'] }}</div>
                                    <div style="font-size:.8125rem;color:#6B7280;margin-top:2px;">
                                        by {{ $row['author'] ?: '—' }} · {{ $row['year'] ?: '—' }} · {{ $row['department'] }}
                                        · {{ ($row['kind'] ?? 'text') === 'topic' ? 'topic match' : 'text overlap' }}
                                    </div>
                                    {{-- score bar --}}
                                    <div style="height:6px;border-radius:6px;background:rgba(127,127,127,.2);margin-top:8px;max-width:320px;">
                                        <div style="height:6px;border-radius:6px;width:{{ min(100, $row['score']) }}%;background:{{ $bs['bar'] }};"></div>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <span style="border-radius:20px;padding:4px 14px;font-size:.875rem;font-weight:700;white-space:nowrap;{{ $bs['badge'] }}">
                                        {{ $row['score'] }}%
                                    </span>
                                    @if (($row['kind'] ?? 'text') === 'text')
                                        <x-filament::button size="sm" color="gray" icon="heroicon-o-eye"
                                            wire:click="viewSimilarity({{ $row['thesis_id'] }})"
                                            wire:loading.attr="disabled" wire:target="viewSimilarity">
                                            View Similarity
                                        </x-filament::button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- ── Passage comparison modal ─────────────────────────────────── --}}
    @if ($passages !== null)
        @php $ob = $bandStyles[$passages['overall_band']]; @endphp
        <div wire:click="closePassages"
             style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.5);padding:1rem;">
            <div wire:click.stop
                 class="sc-panel"
                 style="border-radius:12px;width:100%;max-width:900px;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 25px 50px rgba(0,0,0,.5);">
                {{-- header --}}
                <div class="sc-divider" style="padding:18px 22px;border-bottom:1px solid;display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
                    <div>
                        <div style="font-size:1.05rem;font-weight:700;">Matching passages</div>
                        <div class="sc-muted" style="font-size:.8125rem;margin-top:2px;">vs. “{{ $selectedTitle }}”</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <span style="border-radius:20px;padding:5px 16px;font-size:.95rem;font-weight:700;{{ $ob['badge'] }}">
                            {{ $passages['overall'] }}% overall
                        </span>
                        <button wire:click="closePassages" style="font-size:1.5rem;line-height:1;color:#6B7280;background:none;border:none;cursor:pointer;">&times;</button>
                    </div>
                </div>

                {{-- body --}}
                <div style="padding:16px 22px;overflow-y:auto;">
                    @if (empty($passages['matches']))
                        <p style="color:#16A34A;font-weight:600;">No overlapping passages were found above the matching threshold.</p>
                    @else
                        <p class="sc-muted" style="font-size:.8125rem;margin-bottom:1rem;">
                            {{ $passages['matched_passages'] }} matching passage(s) from {{ $passages['query_passages'] }} passages in your document.
                        </p>
                        <div style="display:flex;flex-direction:column;gap:1rem;">
                            @foreach ($passages['matches'] as $m)
                                @php $mb = $bandStyles[$m['band']]; @endphp
                                <div class="sc-card" style="border-radius:8px;padding:12px 14px;{{ $mb['card'] }}">
                                    <div style="display:flex;justify-content:flex-end;margin-bottom:6px;">
                                        <span style="border-radius:16px;padding:2px 12px;font-size:.8125rem;font-weight:700;{{ $mb['badge'] }}">{{ $m['score_pct'] }}%</span>
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                        <div>
                                            <div class="sc-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;">Your document · p.{{ $m['query_page'] }}</div>
                                            <div style="font-size:.85rem;line-height:1.5;">{{ $m['query_text'] }}</div>
                                        </div>
                                        <div>
                                            <div class="sc-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;">Existing thesis · p.{{ $m['match_page'] }}</div>
                                            <div style="font-size:.85rem;line-height:1.5;">{{ $m['match_text'] }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- footer --}}
                <div class="sc-divider" style="padding:14px 22px;border-top:1px solid;display:flex;justify-content:flex-end;">
                    <x-filament::button color="gray" wire:click="closePassages">Close</x-filament::button>
                </div>
            </div>
        </div>
    @endif

    {{-- branded spinner while a text comparison runs (hidden otherwise) --}}
    <div wire:loading.flex wire:target="runCheck,viewSimilarity"
         style="display:none;position:fixed;inset:0;z-index:60;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:16px;">
        <div class="sc-panel" style="border-radius:12px;box-shadow:0 25px 50px rgba(0,0,0,.45);width:100%;max-width:360px;padding:36px 28px;display:flex;flex-direction:column;align-items:center;text-align:center;">
            <div style="position:relative;width:86px;height:86px;display:flex;align-items:center;justify-content:center;">
                <div style="position:absolute;inset:0;border-radius:50%;border:3px solid rgba(14,138,74,.18);border-top-color:#0E8A4A;animation:scspin .9s linear infinite;"></div>
                <img src="/logo-mark.svg" alt="" style="width:54px;height:54px;border-radius:12px;animation:scpulse 1.4s ease-in-out infinite;">
            </div>
            <div style="margin-top:20px;font-weight:700;font-size:16px;">Comparing documents…</div>
            <div class="sc-muted" style="margin-top:6px;font-size:13px;line-height:1.5;">Analyzing matching passages and similarity. This can take a moment.</div>
        </div>
    </div>
</x-filament-panels::page>
