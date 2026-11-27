import { prefersReducedMotion } from '@/lib/motion';
import { createInertiaApp } from '@inertiajs/react';

const appName = import.meta.env.VITE_APP_NAME || 'Palugada';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#0071e3',
    },
    defaults: {
        // Moving between pages animates; saving something does not.
        visitOptions: (_href, options) => ({
            viewTransition:
                (options.method ?? 'get') === 'get' && !prefersReducedMotion(),
        }),
    },
});
