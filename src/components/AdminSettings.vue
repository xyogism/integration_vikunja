<!--
  - SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div id="vikunja_prefs" class="section">
		<h2>
			<CheckboxMarkedOutlineIcon class="icon" :size="20" />
			{{ t('integration_vikunja', 'Vikunja integration') }}
		</h2>
		<div id="vikunja-content">
			<NcNoteCard type="info">
				{{ t('integration_vikunja', 'Set the Vikunja server URL for this Nextcloud instance. Users cannot change it. The URL must use https.') }}
			</NcNoteCard>
			<NcNoteCard type="info">
				{{ t('integration_vikunja', 'If this Vikunja host resolves to a private address, Nextcloud allows requests only to this https host and port. Other local addresses stay blocked.') }}
			</NcNoteCard>
			<NcTextField
				v-model="state.default_url"
				class="input"
				:label="t('integration_vikunja', 'Vikunja server URL')"
				placeholder="https://vikunja.example.com"
				@update:modelValue="onUrlChanged" />
		</div>
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import CheckboxMarkedOutlineIcon from 'vue-material-design-icons/CheckboxMarkedOutline.vue'

export default {
	name: 'AdminSettings',

	components: {
		CheckboxMarkedOutlineIcon,
		NcNoteCard,
		NcTextField,
	},

	data() {
		return {
			state: loadState('integration_vikunja', 'admin-config', { default_url: '' }),
			timer: null,
		}
	},

	methods: {
		onUrlChanged() {
			clearTimeout(this.timer)
			this.timer = setTimeout(() => {
				this.save()
			}, 800)
		},

		async save() {
			try {
				const response = await axios.put(generateUrl('/apps/integration_vikunja/admin-config'), {
					values: { default_url: this.state.default_url },
				})
				this.state.default_url = response.data.default_url || ''
				showSuccess(t('integration_vikunja', 'Vikunja admin settings saved'))
			} catch (error) {
				const message = error.response?.data?.error || error.message
				showError(t('integration_vikunja', 'Failed to save Vikunja admin settings') + ': ' + message)
			}
		},
	},
}
</script>

<style scoped>
#vikunja_prefs h2 {
	display: flex;
	align-items: center;
	gap: 8px;
}

#vikunja-content {
	margin-left: 40px;
	max-width: 800px;
	display: flex;
	flex-direction: column;
	gap: 12px;
}
</style>
