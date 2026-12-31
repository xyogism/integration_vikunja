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
				{{ t('integration_vikunja', 'Create a Vikunja API token with the Read only preset, or with Read one and Read all on tasks, projects, and the current user. This app never writes to Vikunja.') }}
				<a :href="tokenDocsUrl"
					target="_blank"
					rel="noopener noreferrer"
					class="external">
					{{ t('integration_vikunja', 'How to create a Vikunja API token') }}
				</a>
			</NcNoteCard>
			<NcTextField
				v-model="state.url"
				class="input"
				:label="t('integration_vikunja', 'Vikunja server URL')"
				:placeholder="state.default_url || 'https://vikunja.example.com'"
				@update:modelValue="onUrlChanged" />
			<div v-if="!connected" class="column">
				<NcTextField
					id="vikunja-token"
					v-model="tokenInput"
					class="input"
					type="password"
					:label="t('integration_vikunja', 'API token')"
					placeholder="tk_…"
					:showTrailingButton="!!tokenInput"
					@keyup.enter="connect"
					@trailingButtonClick="tokenInput = ''" />
				<NcButton :disabled="loading || tokenInput === '' || state.url === ''"
					@click="connect">
					{{ t('integration_vikunja', 'Connect to Vikunja') }}
				</NcButton>
			</div>
			<div v-else class="column">
				<label>
					{{ t('integration_vikunja', 'Connected as {user}', { user: connectedAs }) }}
				</label>
				<NcButton @click="disconnect">
					{{ t('integration_vikunja', 'Disconnect from Vikunja') }}
				</NcButton>
			</div>
			<div v-if="connected" class="options">
				<NcFormBox>
					<NcFormBoxSwitch
						:modelValue="state.search_enabled"
						@update:modelValue="onCheckboxChanged($event, 'search_enabled')">
						{{ t('integration_vikunja', 'Enable searching Vikunja tasks and projects') }}
					</NcFormBoxSwitch>
					<NcFormBoxSwitch
						:modelValue="state.link_preview_enabled"
						@update:modelValue="onCheckboxChanged($event, 'link_preview_enabled')">
						{{ t('integration_vikunja', 'Enable Vikunja link previews') }}
					</NcFormBoxSwitch>
				</NcFormBox>
				<NcNoteCard v-if="state.search_enabled" type="warning">
					{{ t('integration_vikunja', 'Search terms you type in Nextcloud are sent to your Vikunja server.') }}
				</NcNoteCard>
			</div>
		</div>
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import CheckboxMarkedOutlineIcon from 'vue-material-design-icons/CheckboxMarkedOutline.vue'

export default {
	name: 'PersonalSettings',

	components: {
		CheckboxMarkedOutlineIcon,
		NcButton,
		NcFormBox,
		NcFormBoxSwitch,
		NcNoteCard,
		NcTextField,
	},

	data() {
		const state = loadState('integration_vikunja', 'user-config', {
			url: '',
			default_url: '',
			token: '',
			token_saved: false,
			user_name: '',
			user_displayname: '',
			search_enabled: false,
			link_preview_enabled: true,
		})
		return {
			state,
			tokenInput: '',
			loading: false,
			urlTimer: null,
			tokenDocsUrl: 'https://vikunja.io/docs/api-tokens/',
		}
	},

	computed: {
		connected() {
			return this.state.token_saved && this.state.user_name !== ''
		},

		connectedAs() {
			return this.state.user_displayname
				? this.state.user_displayname + ' (@' + this.state.user_name + ')'
				: '@' + this.state.user_name
		},
	},

	methods: {
		onUrlChanged() {
			clearTimeout(this.urlTimer)
			this.urlTimer = setTimeout(() => {
				this.saveOptions({ url: this.state.url })
			}, 800)
		},

		onCheckboxChanged(newValue, key) {
			this.state[key] = newValue
			this.saveOptions({ [key]: newValue ? '1' : '0' })
		},

		async connect() {
			this.loading = true
			await this.saveOptions({
				url: this.state.url,
				token: this.tokenInput,
			})
			this.tokenInput = ''
			this.loading = false
		},

		async disconnect() {
			this.state.token_saved = false
			this.state.user_name = ''
			this.state.user_displayname = ''
			await this.saveOptions({ token: '' })
		},

		async saveOptions(values) {
			try {
				const response = await axios.put(generateUrl('/apps/integration_vikunja/config'), { values })
				this.state.url = response.data.url || this.state.url
				this.state.token_saved = !!response.data.token_saved
				this.state.user_name = response.data.user_name || ''
				this.state.user_displayname = response.data.user_displayname || ''
				this.state.token = this.state.token_saved ? 'dummyToken' : ''
				showSuccess(t('integration_vikunja', 'Vikunja settings saved'))
			} catch (error) {
				const message = error.response?.data?.error || error.message
				showError(t('integration_vikunja', 'Failed to save Vikunja settings') + ': ' + message)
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

.column {
	display: flex;
	flex-direction: column;
	gap: 8px;
	align-items: flex-start;
}

.options {
	margin-top: 8px;
}

a.external {
	display: inline-block;
	margin-top: 4px;
}
</style>
