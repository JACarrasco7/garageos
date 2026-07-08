// @ts-check
import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

// https://astro.build/config
export default defineConfig({
	integrations: [
		starlight({
			title: 'My Docs',
			social: [{ icon: 'github', label: 'GitHub', href: 'https://github.com/withastro/starlight' }],
			sidebar: [
				{
					label: 'Guides',
					items: [
						{ label: 'Example Guide', slug: 'guides/example' },
					],
				},
				{
					label: 'Módulos',
					items: [
						{ label: 'Vehicle', slug: 'modules/vehicle' },
						{ label: 'Vehicle Import', slug: 'modules/vehicle-import' },
						{ label: 'Vehicle Import Guide', slug: 'modules/vehicle-import-guide' },
						{ label: 'Vehicle Import Plan', slug: 'modules/vehicle-import-plan' },
						{ label: 'Vehicle Import Flow', slug: 'modules/vehicle-import-flow' },
						{ label: 'Vehicle Import Analysis', slug: 'modules/vehicle-import-analysis' },
						{ label: 'Alerts', slug: 'modules/alerts' },
						{ label: 'Documents', slug: 'modules/documents' },
						{ label: 'Identity', slug: 'modules/identity' },
						{ label: 'Maintenance', slug: 'modules/maintenance' },
						{ label: 'Marketplace', slug: 'modules/marketplace' },
					],
				},
				{
					label: 'Reference',
					items: [{ autogenerate: { directory: 'reference' } }],
				},
			],
		}),
	],
});
