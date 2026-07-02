import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import PageLoadingOverlay from './Components/PageLoadingOverlay';

createInertiaApp({
    title: (title) => title ? `${title} — Thesis Repository` : 'Thesis Repository',
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });
        return pages[`./Pages/${name}.jsx`];
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <>
                <PageLoadingOverlay />
                <App {...props} />
            </>
        );
    },
});
