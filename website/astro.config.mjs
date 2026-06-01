import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

export default defineConfig({
    site: process.env.SITE ?? 'https://sensiolabs.github.io',
    base: process.env.BASE_PATH ?? '/lumine-admin-bundle',
    integrations: [
        starlight({
            title: 'LumineAdminBundle',
            description: 'Modern Symfony admin panel — auto-generated CRUD from annotated Resource classes.',
            logo: {
                src: './src/assets/logo.svg',
                alt: 'LumineAdminBundle',
            },
            social: {
                github: 'https://github.com/marilenaRM/admin-bundle',
            },
            editLink: {
                baseUrl: 'https://github.com/marilenaRM/admin-bundle/edit/main/website/',
            },
            sidebar: [
                {
                    label: 'Live Demo',
                    link: '/demo/',
                },
                {
                    label: 'Getting Started',
                    items: [
                        { label: 'Quick Start', link: '/getting-started/' },
                        { label: 'Configuration', link: '/configuration/' },
                    ],
                },
                {
                    label: 'Fields',
                    link: '/fields/',
                },
                {
                    label: 'Features',
                    items: [
                        { label: 'Dashboard & Widgets', link: '/dashboard/' },
                        { label: 'Navigation', link: '/navigation/' },
                        { label: 'Security', link: '/security/' },
                        { label: 'Export', link: '/export/' },
                        { label: 'Soft Delete', link: '/soft-delete/' },
                    ],
                },
                {
                    label: 'Extending',
                    link: '/extending/',
                },
                {
                    label: 'Cookbook',
                    items: [
                        { label: 'Simple CRUD', link: '/cookbook/simple-crud/' },
                        { label: 'Relation fields', link: '/cookbook/relation-field/' },
                        { label: 'Role-based security', link: '/cookbook/role-security/' },
                        { label: 'Dashboard', link: '/cookbook/dashboard/' },
                    ],
                },
            ],
        }),
    ],
});
