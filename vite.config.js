/**
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
import { createAppConfig } from '@nextcloud/vite-config'

const isProduction = process.env.NODE_ENV === 'production'

export default createAppConfig({
	personalSettings: 'src/personalSettings.js',
	adminSettings: 'src/adminSettings.js',
	dashboard: 'src/dashboard.js',
}, {
	config: {
		css: {
			modules: {
				localsConvention: 'camelCase',
			},
		},
		build: {
			cssCodeSplit: true,
		},
	},
	inlineCSS: { relativeCSSInjection: true },
	minify: isProduction,
})
