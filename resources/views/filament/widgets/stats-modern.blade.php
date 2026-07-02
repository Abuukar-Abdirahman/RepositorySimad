<div
    style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;"
>
    @foreach ($cards as $c)
        <div
            style="
                position:relative;overflow:hidden;border-radius:1rem;
                padding:1.1rem 1.25rem 0.6rem;color:#fff;
                background:linear-gradient(135deg, {{ $c['from'] }}, {{ $c['to'] }});
                box-shadow:0 12px 26px -12px {{ $c['to'] }};
            "
        >
            {{-- soft decorative glow --}}
            <span style="position:absolute;top:-40px;right:-30px;width:120px;height:120px;border-radius:9999px;background:rgba(255,255,255,.15);"></span>

            <div style="position:relative;display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;">
                <span style="font-size:.78rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;opacity:.95;">
                    {{ $c['label'] }}
                </span>
                <span style="background:rgba(255,255,255,.22);border-radius:.65rem;padding:.4rem;display:inline-flex;">
                    {{ svg($c['icon'], 'h-5 w-5') }}
                </span>
            </div>

            <div style="position:relative;font-size:2rem;font-weight:800;line-height:1.15;margin-top:.45rem;">
                {{ $c['value'] }}
            </div>
            <div style="position:relative;font-size:.78rem;opacity:.92;margin-top:.1rem;">
                {{ $c['desc'] }}
            </div>

            <svg viewBox="0 0 100 28" preserveAspectRatio="none" style="position:relative;width:100%;height:34px;margin-top:.5rem;display:block;">
                <polygon points="{{ $c['spark'] }} 100,28 0,28" fill="rgba(255,255,255,.18)" stroke="none" />
                <polyline
                    points="{{ $c['spark'] }}"
                    fill="none" stroke="rgba(255,255,255,.95)" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round"
                    vector-effect="non-scaling-stroke"
                />
            </svg>
        </div>
    @endforeach
</div>
