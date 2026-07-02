<x-filament-panels::page>
    @php
        $labelStyle = 'display:block;font-weight:600;font-size:.8125rem;margin-bottom:.375rem;';
        $gridStyle = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;';
        $statusColors = [
            'active' => 'background:linear-gradient(135deg,#22c55e,#15803d);color:#fff;box-shadow:0 4px 12px -2px rgba(22,163,74,.55);',
            'archived' => 'background:linear-gradient(135deg,#9ca3af,#4b5563);color:#fff;box-shadow:0 4px 12px -2px rgba(107,114,128,.45);',
            'hidden' => 'background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;box-shadow:0 4px 12px -2px rgba(220,38,38,.5);',
        ];
    @endphp

    {{-- ── Picker (searchable Filament selects) ─────────────────────── --}}
    <x-filament::section icon="heroicon-o-arrow-down-tray">
        <x-slot name="heading">Download theses by department & year</x-slot>
        <x-slot name="description">Pick a department and an academic year to list the uploaded PDFs, then download any of them.</x-slot>

        {{ $this->form }}
    </x-filament::section>

    @php
        $deptId = data_get($this->data, 'department_id');
        $year = data_get($this->data, 'academic_year');
    @endphp

    {{-- ── Results ──────────────────────────────────────────────────── --}}
    @if ($deptId && $year)
        <x-filament::section icon="heroicon-o-document-text" class="fi-mt-6" style="margin-top:1.5rem;">
            <x-slot name="heading">PDFs ({{ $this->theses->count() }})</x-slot>
            <x-slot name="description">{{ $this->selectedDepartmentName }} · {{ $year }}</x-slot>

            @if ($this->theses->isEmpty())
                <p style="color:#6B7280;">No thesis PDFs were uploaded for this department and academic year.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:.6rem;">
                    @foreach ($this->theses as $t)
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;border-radius:8px;padding:12px 16px;background:rgba(127,127,127,.06);">
                            <div style="flex:1;min-width:240px;">
                                <div style="font-weight:600;font-size:.95rem;">{{ $t->title }}</div>
                                <div style="font-size:.8125rem;color:#6B7280;margin-top:2px;">
                                    by {{ $t->author_name ?: '—' }}
                                    @if ($t->file_size) · {{ $t->getFileSizeFormatted() }} @endif
                                    · {{ $t->downloads_count }} download{{ $t->downloads_count == 1 ? '' : 's' }}
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <span style="border-radius:16px;padding:3px 12px;font-size:.75rem;font-weight:700;text-transform:capitalize;{{ $statusColors[$t->status] ?? 'background:#6B7280;color:#fff;' }}">{{ $t->status }}</span>
                                <a href="{{ route('admin.thesis.download', $t) }}"
                                   onmouseover="this.style.filter='brightness(1.08)';this.style.transform='translateY(-1px)';"
                                   onmouseout="this.style.filter='';this.style.transform='';"
                                   style="display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:8px;font-size:.8125rem;font-weight:600;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;text-decoration:none;box-shadow:0 6px 16px -4px rgba(37,99,235,.6);transition:filter .15s ease,transform .15s ease,box-shadow .15s ease;">
                                    <svg style="width:16px;height:16px;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    Download
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
