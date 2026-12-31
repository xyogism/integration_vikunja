<!--
  - SPDX-FileCopyrightText: 2026 xela sioul and integration_vikunja contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div class="vikunja-dashboard" :aria-label="title">
		<div v-if="state === 'loading'" class="vikunja-dashboard__loading">
			<NcLoadingIcon :size="32" :name="t('integration_vikunja', 'Loading Vikunja tasks')" />
		</div>
		<NcEmptyContent v-else-if="emptyMessage"
			:name="emptyMessage">
			<template #icon>
				<CheckboxMarkedOutlineIcon />
			</template>
			<template #action>
				<a v-if="state !== 'ok'" :href="settingsUrl">
					<NcButton>
						{{ t('integration_vikunja', 'Connect to Vikunja') }}
					</NcButton>
				</a>
			</template>
		</NcEmptyContent>
		<div v-else class="vikunja-dashboard__groups">
			<section v-for="group in visibleGroups" :key="group.id" class="vikunja-dashboard__group">
				<h3>{{ group.label }}</h3>
				<ul>
					<li v-for="task in group.tasks" :key="task.id">
						<a :href="task.url"
							target="_blank"
							rel="noopener noreferrer"
							class="vikunja-dashboard__task">
							<span class="vikunja-dashboard__title">{{ task.title }}</span>
							<span v-if="task.due_date" class="vikunja-dashboard__due">{{ formatDue(task.due_date) }}</span>
						</a>
					</li>
				</ul>
			</section>
			<a v-if="vikunjaUrl"
				class="vikunja-dashboard__more"
				:href="vikunjaUrl"
				target="_blank"
				rel="noopener noreferrer">
				{{ t('integration_vikunja', 'Open Vikunja') }}
			</a>
		</div>
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import CheckboxMarkedOutlineIcon from 'vue-material-design-icons/CheckboxMarkedOutline.vue'

export default {
	name: 'VikunjaDashboard',

	components: {
		NcButton,
		NcEmptyContent,
		NcLoadingIcon,
		CheckboxMarkedOutlineIcon,
	},

	props: {
		title: {
			type: String,
			required: true,
		},
	},

	data() {
		return {
			state: 'loading',
			overdue: [],
			dueSoon: [],
			other: [],
			initialState: loadState('integration_vikunja', 'dashboard-config', {
				connected: false,
				vikunja_url: '',
				settings_url: generateUrl('/settings/user/connected-accounts'),
			}),
		}
	},

	computed: {
		settingsUrl() {
			return this.initialState.settings_url || generateUrl('/settings/user/connected-accounts')
		},

		vikunjaUrl() {
			return this.initialState.vikunja_url || ''
		},

		visibleGroups() {
			return [
				{ id: 'overdue', label: t('integration_vikunja', 'Overdue'), tasks: this.overdue },
				{ id: 'due_soon', label: t('integration_vikunja', 'Due soon'), tasks: this.dueSoon },
				{ id: 'other', label: t('integration_vikunja', 'Other open tasks'), tasks: this.other },
			].filter((group) => group.tasks.length > 0)
		},

		emptyMessage() {
			if (this.state === 'no-token') {
				return t('integration_vikunja', 'No Vikunja account connected')
			}
			if (this.state === 'error') {
				return t('integration_vikunja', 'Could not load Vikunja tasks')
			}
			if (this.state === 'ok' && this.visibleGroups.length === 0) {
				return t('integration_vikunja', 'No open Vikunja tasks')
			}
			return ''
		},
	},

	mounted() {
		this.fetchTasks()
	},

	methods: {
		async fetchTasks() {
			if (!this.initialState.connected) {
				this.state = 'no-token'
				return
			}
			this.state = 'loading'
			try {
				const response = await axios.get(generateUrl('/apps/integration_vikunja/tasks'))
				this.overdue = response.data.overdue || []
				this.dueSoon = response.data.due_soon || []
				this.other = response.data.other || []
				this.state = 'ok'
			} catch (error) {
				console.error(error)
				this.state = 'error'
			}
		},

		formatDue(value) {
			const date = new Date(value)
			if (Number.isNaN(date.getTime())) {
				return value
			}
			return date.toLocaleString(undefined, {
				month: 'short',
				day: 'numeric',
				hour: '2-digit',
				minute: '2-digit',
			})
		},
	},
}
</script>

<style scoped>
.vikunja-dashboard {
	height: 100%;
	overflow: auto;
	padding: 0 8px 8px;
}

.vikunja-dashboard__loading {
	display: flex;
	justify-content: center;
	padding: 24px 0;
}

.vikunja-dashboard__group h3 {
	margin: 8px 4px 4px;
	font-size: 0.85rem;
	font-weight: 600;
	color: var(--color-text-maxcontrast);
	text-transform: uppercase;
	letter-spacing: 0.03em;
}

.vikunja-dashboard__group ul {
	list-style: none;
	margin: 0;
	padding: 0;
}

.vikunja-dashboard__task {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 2px;
	padding: 8px;
	border-radius: var(--border-radius-large, 8px);
	color: var(--color-main-text);
	text-decoration: none;
}

.vikunja-dashboard__task:hover,
.vikunja-dashboard__task:focus {
	background-color: var(--color-background-hover);
}

.vikunja-dashboard__title {
	overflow-wrap: anywhere;
}

.vikunja-dashboard__due {
	color: var(--color-text-maxcontrast);
	font-size: 0.85rem;
}

.vikunja-dashboard__more {
	display: inline-block;
	margin: 8px 8px 0;
}
</style>
