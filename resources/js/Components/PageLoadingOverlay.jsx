import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';

export default function PageLoadingOverlay() {
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        let showTimer;
        let hideTimer;
        let startedAt = 0;

        const cleanupStart = router.on('start', () => {
            window.clearTimeout(hideTimer);
            startedAt = Date.now();
            showTimer = window.setTimeout(() => setVisible(true), 160);
        });

        const cleanupFinish = router.on('finish', () => {
            window.clearTimeout(showTimer);

            const elapsed = Date.now() - startedAt;
            const remaining = Math.max(0, 520 - elapsed);

            hideTimer = window.setTimeout(() => setVisible(false), remaining);
        });

        return () => {
            window.clearTimeout(showTimer);
            window.clearTimeout(hideTimer);
            cleanupStart();
            cleanupFinish();
        };
    }, []);

    if (!visible) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-[100] flex items-center justify-center bg-[#001a13]/92 backdrop-blur-sm">
            <div className="relative flex h-32 w-32 items-center justify-center">
                <div className="absolute inset-0 rounded-full border border-emerald-500/15 bg-emerald-500/5 shadow-[0_0_34px_rgba(16,185,129,0.18)]" />
                <div className="absolute inset-2 rounded-full border border-emerald-400/10" />
                <div className="absolute inset-0 animate-spin rounded-full border-4 border-transparent border-r-emerald-500 border-t-emerald-500/80" />
                <div className="absolute inset-4 animate-[loading-spin-reverse_1.6s_linear_infinite] rounded-full border-2 border-transparent border-b-emerald-300/35 border-l-emerald-300/35" />

                <div className="relative flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl bg-emerald-600 shadow-lg shadow-emerald-950/40 ring-1 ring-emerald-300/20">
                    <img src="/logo-mark.svg" alt="SIMAD Repository logo" className="h-full w-full object-cover" />
                </div>
            </div>
        </div>
    );
}
