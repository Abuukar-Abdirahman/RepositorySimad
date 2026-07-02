<x-filament-panels::page>
    {{-- Reusable field label: inherits the theme text colour (works in light & dark). --}}
    @php
        $labelStyle = 'display:block;font-weight:600;font-size:.8125rem;margin-bottom:.375rem;';
        $gridStyle = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem;';
    @endphp

    {{-- ── 1. Full report builder ───────────────────────────────────── --}}
    <form method="GET">
        <x-filament::section icon="heroicon-o-chart-pie">
            <x-slot name="heading">Build a report</x-slot>
            <x-slot name="description">Choose a report and optional filters, then open it as a printable PDF or download it as Excel.</x-slot>

            <div style="{{ $gridStyle }}">
                <div>
                    <label style="{{ $labelStyle }}">Report</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select name="type" required>
                            @foreach ($this->getReportGroups() as $group => $items)
                                <optgroup label="{{ $group }}">
                                    @foreach ($items as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="{{ $labelStyle }}">Department</label>
                    <x-searchable-select
                        name="department_id"
                        :options="$this->getDepartments()->pluck('name', 'id')->all()"
                        placeholder="Search department…"
                        empty-option="All departments"
                    />
                </div>

                @if ($this->getFaculties()->isNotEmpty())
                    <div>
                        <label style="{{ $labelStyle }}">Faculty</label>
                        <x-searchable-select
                            name="faculty_id"
                            :options="$this->getFaculties()->pluck('name', 'id')->all()"
                            placeholder="Search faculty…"
                            empty-option="All faculties"
                        />
                    </div>
                @endif

                <div>
                    <label style="{{ $labelStyle }}">Academic year</label>
                    <x-searchable-select
                        name="academic_year"
                        :options="collect($this->getAcademicYears())->mapWithKeys(fn ($y) => [$y => $y])->all()"
                        placeholder="Search year…"
                        empty-option="All years"
                    />
                </div>

                <div>
                    <label style="{{ $labelStyle }}">Status</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select name="status">
                            <option value="">Any status</option>
                            @foreach ($this->getStatuses() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="{{ $labelStyle }}">Top N <span style="font-weight:400;opacity:.6;">(downloads / views / searches)</span></label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" name="limit" min="1" max="200" value="20" />
                    </x-filament::input.wrapper>
                </div>
            </div>

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.5rem;">
                <x-filament::button
                    type="submit"
                    color="danger"
                    icon="heroicon-o-document-arrow-down"
                    formaction="{{ route('admin.reports.print') }}"
                    formtarget="_blank">
                    Open PDF (Print)
                </x-filament::button>

                <x-filament::button
                    type="submit"
                    color="success"
                    icon="heroicon-o-table-cells"
                    formaction="{{ route('admin.reports.export') }}">
                    Download Excel
                </x-filament::button>
            </div>
        </x-filament::section>
    </form>

    {{-- ── 2. Quick department thesis report ────────────────────────── --}}
    <form method="GET">
        <input type="hidden" name="type" value="theses">

        <x-filament::section icon="heroicon-o-building-library" collapsible>
            <x-slot name="heading">Department thesis report</x-slot>
            <x-slot name="description">Pick a department to instantly get the full thesis list for just that department.</x-slot>

            <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
                <div style="flex:1;min-width:240px;">
                    <label style="{{ $labelStyle }}">Department</label>
                    <x-searchable-select
                        name="department_id"
                        :options="$this->getDepartments()->pluck('name', 'id')->all()"
                        placeholder="Select a department…"
                        :required="true"
                    />
                </div>

                <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                    <x-filament::button
                        type="submit"
                        color="danger"
                        icon="heroicon-o-document-arrow-down"
                        formaction="{{ route('admin.reports.print') }}"
                        formtarget="_blank">
                        PDF
                    </x-filament::button>

                    <x-filament::button
                        type="submit"
                        color="success"
                        icon="heroicon-o-table-cells"
                        formaction="{{ route('admin.reports.export') }}">
                        Excel
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    </form>

    {{-- ── 3. Reference: what each report contains ──────────────────── --}}
    <x-filament::section icon="heroicon-o-information-circle" collapsed collapsible>
        <x-slot name="heading">What's in each report?</x-slot>

        <ul style="list-style:disc;padding-left:1.25rem;display:flex;flex-direction:column;gap:.4rem;">
            <li><strong>Theses Master List</strong> — every thesis with full metadata.</li>
            <li><strong>By Department / Faculty / Year</strong> — counts, totals and percentages.</li>
            <li><strong>Most Downloaded / Viewed</strong> — engagement rankings (use Top N).</li>
            <li><strong>Popular Searches</strong> — most-searched queries on the public site.</li>
            <li><strong>AI Extraction Status</strong> — completed / pending / failed / flagged breakdown.</li>
            <li><strong>Flagged Duplicate Theses</strong> — items caught by the similarity check.</li>
        </ul>
    </x-filament::section>
</x-filament-panels::page>
