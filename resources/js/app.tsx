import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

type Page = { default: ComponentType };

const modulePages = import.meta.glob<Page>('./modules/*/pages/**/*.tsx');
const corePages = import.meta.glob<Page>('./core/pages/**/*.tsx');

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const [head, ...rest] = name.split('/');
        const inModule = rest.length > 0;

        const path = inModule
            ? `./modules/${head.replace(/([a-z0-9])([A-Z])/g, '$1-$2').toLowerCase()}/pages/${rest.join('/')}.tsx`
            : `./core/pages/${head}.tsx`;

        const page = await resolvePageComponent<Page>(
            path,
            inModule ? modulePages : corePages,
        );

        return page.default;
    },
    progress: {
        color: '#4B5563',
    },
});
