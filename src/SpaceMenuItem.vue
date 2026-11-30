<!--
	@copyright Copyright (c) 2017 Arawa

	@author 2023 Baptiste Fotia <baptiste.fotia@arawa.fr>

	@license GNU AGPL version 3 or any later version

	This program is free software: you can redistribute it and/or modify
	it under the terms of the GNU Affero General Public License as
	published by the Free Software Foundation, either version 3 of the
	License, or (at your option) any later version.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU Affero General Public License for more details.

	You should have received a copy of the GNU Affero General Public License
	along with this program.  If not, see <http://www.gnu.org/licenses/>.
-->
<template>
	<NcAppNavigationItem
		:key="space.id"
		:class="'workspace-sidebar '+(isActiveRoute ? 'space-selected' : '')"
		:allow-collapse="true"
		:open="isOpen"
		:name="spaceName"
		:to="{name: 'hub.home', params: { spaceId: space.id }}"
		@update:open="onToggleOpen">
		<template #icon>
			<NcAppNavigationIconBullet slot="icon" :color="space.color" />
		</template>
		<template #counter>
			<CounterPill class="user-counter"
				:count="userCount"
				:path="mdiAccount"
				:label="n('workspace', '%n user', '%n users', userCount)" />
		</template>
		<MenuItemSelector />
		<div v-if="isOpen">
			<NcAppNavigationCaption
				ref="navigationGroup"
				:open="captionOpened"
				:name="t('workspace', 'Workspace groups')">
				<template v-if="!space.currentUserIsSimpleUser" #actionsTriggerIcon>
					<NcPopover placement="right"
						:triggers="['hover']">
						<template #trigger="{ attrs }">
							<Plus v-bind="attrs"
								:name="t('workspace', 'Create a workspace group')"
								:size="20"
								@click="openCaption" />
						</template>
						<template #default>
							<div class="popover-content">
								{{ t('workspace', 'Create a workspace group') }}
							</div>
						</template>
					</NcPopover>
				</template>
				<template v-if="!space.currentUserIsSimpleUser" #actions>
					<NcActionText :class="'space-text'">
						{{ t('workspace', 'Create a workspace group') }}
					</NcActionText>
					<NcActionInput v-show="true"
						ref="createGroupInput"
						:class="'ws-modal-action'"
						icon="icon-group"
						:close-after-click="true"
						:show-trailing-button="true"
						@submit="onNewWorkspaceGroup" />
				</template>
			</NcAppNavigationCaption>

			<GroupMenuItem
				v-for="group in sortedGroups(Object.values(space.groups ?? []), spaceName)"
				:key="group.gid"
				:group="group"
				:count="group.usersCount"
				:space-id="space.id"
				:space-name="spaceName" />
			<NcAppNavigationCaption v-if="$root.$data.addedGroupDisabled === false || Object.keys(space.added_groups).length > 0"
				:name="t('workspace', 'Added groups')">
				<template v-if="!space.currentUserIsSimpleUser" #actions>
					<NcActionButton v-if="$root.$data.addedGroupDisabled === false"
						:aria-label="t('workspace', 'Add a group')"
						@click="toggleAddGroupModal">
						<template #icon>
							<NcPopover placement="right"
								:triggers="['hover']">
								<template #trigger="{ attrs }">
									<Plus v-bind="attrs"
										:size="20" />
								</template>
								<template #default>
									<div class="popover-content">
										{{ t('workspace', 'Add a group') }}
									</div>
								</template>
							</NcPopover>
						</template>
					</NcActionButton>
				</template>
			</NcAppNavigationCaption>
			<SelectConnectedGroups v-if="isAddGroupModalOpen" :space="space" @close="toggleAddGroupModal" />
			<GroupMenuItem
				v-for="group in sortedGroups(Object.values(space.added_groups ?? []), spaceName)"
				:key="group.gid"
				:group="group"
				:space-id="space.id"
				:space-name="spaceName"
				:count="group.usersCount"
				:added-group="true" />
		</div>
	</NcAppNavigationItem>
</template>

<script>
import { generateUrl } from '@nextcloud/router'
import { getLocale } from '@nextcloud/l10n'
import GroupMenuItem from './GroupMenuItem.vue'
import MenuItemSelector from './MenuItemSelector.vue'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcActionInput from '@nextcloud/vue/components/NcActionInput'
import NcActionText from '@nextcloud/vue/components/NcActionText'
import NcAppNavigationCaption from '@nextcloud/vue/components/NcAppNavigationCaption'
import NcAppNavigationIconBullet from '@nextcloud/vue/components/NcAppNavigationIconBullet'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import CounterPill from './components/CounterPill.vue'
import { mdiAccount } from '@mdi/js'
import Plus from 'vue-material-design-icons/Plus.vue'
import SelectConnectedGroups from './SelectConnectedGroups.vue'
import NcPopover from '@nextcloud/vue/components/NcPopover'

export default {
	name: 'SpaceMenuItem',
	components: {
		GroupMenuItem,
		MenuItemSelector,
		NcActionButton,
		NcActionInput,
		NcActionText,
		NcAppNavigationCaption,
		NcAppNavigationIconBullet,
		NcAppNavigationItem,
		CounterPill,
		Plus,
		SelectConnectedGroups,
		NcPopover,
	},
	props: {
		space: {
			type: Object,
			required: true,
		},
		spaceName: {
			type: String,
			required: true,
		},
	},
	data() {
		return {
			mdiAccount,
			workspaceGroups: [],
			connectedGroups: [],
			// Explicitly toggled open via the collapse arrow, independently of navigation.
			// Stays open across route changes, unlike the active-route state.
			manuallyOpen: false,
			captionOpened: false,
			// Added groups
			isAddGroupModalOpen: false,
		}
	},
	computed: {
		userCount() {
			return this.$store.getters.getSpaceUserCount(this.spaceName)
		},
		// True while this workspace's hub (or one of its groups) is the current route,
		// regardless of how navigation got here (sidebar click, workspace table, ...).
		isActiveRoute() {
			const id = this.space.id.toString()
			return this.$route.params.spaceId === id || this.$route.params.space === id
		},
		isOpen() {
			return this.manuallyOpen || this.isActiveRoute
		},
	},
	methods: {
		onToggleOpen(value) {
			this.manuallyOpen = value
		},
		openCaption() {
			this.captionOpened = true
		},
		// sorts groups alphabetically
		sortedGroups(groups, space) {
			groups.sort((a, b) => {
				// Makes sure the GE- group is first in the list
				// These tests must happen before the tests for the U- group
				const GEGroup = this.$store.getters.GEGroup(space)
				if (a.gid === GEGroup) {
					return -1
				}
				if (b.gid === GEGroup) {
					return 1
				}
				// Makes sure the U- group is second in the list
				// These tests must be done after the tests for the GE- group
				const UGroup = this.$store.getters.UGroup(space)
				if (a.gid === UGroup) {
					return -1
				}
				if (b.gid === UGroup) {
					return 1
				}
				// Normal locale based sort
				// Some javascript engines don't support localCompare's locales
				// and options arguments.
				// This is especially the case of the mocha test framework
				try {
					return a.displayName.localeCompare(b.displayName, getLocale(), {
						sensitivity: 'base',
						ignorePunctuation: true,
					})
				} catch (e) {
					return a.displayName.localeCompare(b.displayName)
				}
			})

			return groups
		},

		toggleAddGroupModal() {
			this.isAddGroupModalOpen = !this.isAddGroupModalOpen
		},

		onNewWorkspaceGroup(e) {
			// Hide and clean popup menu
			this.captionOpened = false

			// Don't accept empty names
			const gid = e.target[0].value
			if (!gid) {
				return
			}
			// Creates group
			this.$store.dispatch('createGroup', { space: this.space, gid })
		},

		getSpacePath() {
			const url = generateUrl('/workspace/{id}', { id: this.space.id })
			return url.substr(url.indexOf('/workspace/'))
		},
	},
}
</script>

<style>
.action.space-text {
	padding-inline-start: 44px;
}

.action.ws-modal-action.active {
	background-color: transparent !important;
}

.popover-content {
	padding: 8px;
}
</style>
