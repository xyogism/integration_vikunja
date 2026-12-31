/*!
 * SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { createApp } from 'vue'
import PersonalSettings from './components/PersonalSettings.vue'

const app = createApp(PersonalSettings)
app.mixin({ methods: { t, n } })
app.mount('#vikunja_prefs')
