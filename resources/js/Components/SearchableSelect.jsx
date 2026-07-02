import { useEffect, useMemo, useRef, useState } from 'react';

/**
 * A select dropdown you can type into to filter the options (combobox).
 *
 * Props:
 *  - value:        currently selected value ('' = none)
 *  - onChange:     (value) => void
 *  - options:      [{ value, label }]
 *  - placeholder:  text shown when nothing is selected (also the "clear" row)
 *  - searchPlaceholder: placeholder for the type-to-filter input
 */
export default function SearchableSelect({
    value,
    onChange,
    options,
    placeholder = 'Select...',
    searchPlaceholder = 'Type to filter...',
}) {
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const rootRef = useRef(null);
    const inputRef = useRef(null);

    const selected = options.find((o) => String(o.value) === String(value));

    // Clearing row + the options that match what the user typed.
    const filtered = useMemo(() => {
        const term = search.trim().toLowerCase();
        const matches = term
            ? options.filter((o) => o.label.toLowerCase().includes(term))
            : options;
        return [{ value: '', label: placeholder, isClear: true }, ...matches];
    }, [search, options, placeholder]);

    // Close when clicking outside.
    useEffect(() => {
        if (!open) return;
        const onClickOutside = (e) => {
            if (rootRef.current && !rootRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', onClickOutside);
        return () => document.removeEventListener('mousedown', onClickOutside);
    }, [open]);

    // Focus the filter box and reset state each time we open.
    useEffect(() => {
        if (open) {
            setSearch('');
            setActiveIndex(0);
            const t = setTimeout(() => inputRef.current?.focus(), 0);
            return () => clearTimeout(t);
        }
    }, [open]);

    const choose = (option) => {
        onChange(option.value);
        setOpen(false);
    };

    const onKeyDown = (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActiveIndex((i) => Math.min(i + 1, filtered.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActiveIndex((i) => Math.max(i - 1, 0));
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (filtered[activeIndex]) choose(filtered[activeIndex]);
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <div ref={rootRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((o) => !o)}
                className="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-3 py-3 text-left text-sm text-gray-800 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-100"
            >
                <span className={selected ? 'truncate' : 'truncate text-gray-500'}>
                    {selected ? selected.label : placeholder}
                </span>
                <svg
                    className={`ml-2 h-4 w-4 flex-none text-gray-400 transition-transform ${open ? 'rotate-180' : ''}`}
                    fill="none"
                    viewBox="0 0 24 24"
                    strokeWidth={2}
                    stroke="currentColor"
                >
                    <path strokeLinecap="round" strokeLinejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            {open && (
                <div className="absolute z-20 mt-2 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xl shadow-emerald-900/10">
                    <div className="border-b border-gray-100 p-2">
                        <div className="flex items-center gap-2 rounded-md bg-gray-50 px-2 py-1.5">
                            <svg className="h-4 w-4 flex-none text-gray-400" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="m21 21-5.2-5.2m0 0a7.5 7.5 0 1 0-10.6-10.6 7.5 7.5 0 0 0 10.6 10.6Z" />
                            </svg>
                            <input
                                ref={inputRef}
                                type="text"
                                value={search}
                                onChange={(e) => {
                                    setSearch(e.target.value);
                                    setActiveIndex(0);
                                }}
                                onKeyDown={onKeyDown}
                                placeholder={searchPlaceholder}
                                className="min-w-0 flex-1 bg-transparent text-sm text-gray-800 outline-none placeholder:text-gray-400"
                            />
                        </div>
                    </div>

                    <ul className="max-h-60 overflow-y-auto py-1">
                        {filtered.length === 1 && (
                            <li className="px-3 py-3 text-sm text-gray-400">No matches</li>
                        )}
                        {filtered.map((option, index) => {
                            const isSelected = String(option.value) === String(value);
                            const isActive = index === activeIndex;
                            return (
                                <li key={`${option.value}-${index}`}>
                                    <button
                                        type="button"
                                        onMouseEnter={() => setActiveIndex(index)}
                                        onClick={() => choose(option)}
                                        className={`flex w-full items-center justify-between px-3 py-2 text-left text-sm transition ${
                                            isActive ? 'bg-emerald-50 text-emerald-800' : 'text-gray-700'
                                        } ${option.isClear ? 'text-gray-500' : ''}`}
                                    >
                                        <span className="truncate">{option.label}</span>
                                        {isSelected && !option.isClear && (
                                            <svg className="h-4 w-4 flex-none text-emerald-600" fill="none" viewBox="0 0 24 24" strokeWidth={2.2} stroke="currentColor">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        )}
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            )}
        </div>
    );
}
