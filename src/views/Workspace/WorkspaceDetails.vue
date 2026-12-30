<!--
	@copyright Copyright (c) 2017 Arawa

	@author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
	@author 2021 Cyrille Bollu <cyrille@bollu.be>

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
	<div v-if="!$store.state.loadingUsersWaiting && space">
		<div class="header">
			<div class="space-name">
				<div class="space-color-picker color-dot"
					:style="{backgroundColor: $store.getters.getSpaceByNameOrId($route.params.space).color}" />
				<span class="titles-for-space">
					{{ title }}
				</span>
				<HoverPopover v-slot="{ attrs }" :text="getQuotaHover">
					<NcCounterBubble v-bind="attrs"
						:class="isESR ? 'quota-bubble-esr' : 'quota-bubble'"
						type="outlined"
						:raw="true"
						:count="getQuota" />
				</HoverPopover>
			</div>
			<div class="space-actions">
				<NcActions v-if="showActionButtons()"
					ref="ncAction"
					defaultIcon="icon-add"
					@closed="createGroup = false">
					<NcActionButton icon="icon-user"
						:closeAfterClick="true"
						@click="showSelectUsersModal = true">
						{{ t('workspace', 'Add users') }}
					</NcActionButton>
					<NcActionButton v-show="!createGroup"
						@click="openCreateGroupInput">
						<template #icon>
							<GroupIcon name="icon-group" />
						</template>
						{{ t('workspace', 'Create a workspace group') }}
					</NcActionButton>
					<NcActionInput v-show="createGroup"
						ref="createGroupInput"
						:closeAfterClick="true"
						:showTrailingButton="true"
						@submit="onNewGroup">
						<template #icon>
							<GroupIcon name="icon-group" />
						</template>
						{{ t('workspace', 'Group name') }}
					</NcActionInput>
					<NcActionButton v-if="$root.$data.addedGroupDisabled === false"
						:closeAfterClick="true"
						@click="toggleShowConnectedGroups">
						<template #icon>
							<GroupIcon added :size="16" />
						</template>
						{{ t('workspace', 'Add a group') }}
					</NcActionButton>
				</NcActions>
				<NcActions>
					<NcActionButton v-if="$root.$data.isUserGeneralAdmin"
						icon="icon-rename"
						@click="toggleShowEditWorkspaceModal">
						{{ t('workspace', 'Edit the workspace') }}
					</NcActionButton>
				</NcActions>
				<NcActions v-if="$root.$data.isUserGeneralAdmin">
					<NcActionButton icon="icon-delete"
						:closeAfterClick="true"
						@click="toggleShowDelWorkspaceModal">
						{{ t('workspace', 'Delete space') }}
					</NcActionButton>
				</NcActions>
			</div>
		</div>
		<NoUsers v-if="$store.state.noUsers" />
		<UserTable v-else
			:key="'user-' + $route.params.space" />
		<AddUsersDialog v-if="showSelectUsersModal"
			@close="showSelectUsersModal = false" />
		<SelectConnectedGroups v-if="showSelectConnectedGroups"
			:space="space"
			@close="toggleShowConnectedGroups" />
		<RemoveSpace v-if="showDelWorkspaceModal"
			:spaceName="title"
			:deleting="deleting"
			@close="toggleShowDelWorkspaceModal"
			@handle-delete="deleteSpace" />
		<EditWorkspace v-if="showEditWorkspaceModal"
			:space="$store.getters.getSpaceByNameOrId($route.params.space)"
			@close="toggleShowEditWorkspaceModal" />
	</div>
</template>

<script>
import EditWorkspace from '../../components/Workspace/EditWorkspace.vue'
import NcActions from '@nextcloud/vue/components/NcActions'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcActionInput from '@nextcloud/vue/components/NcActionInput'
import NcCounterBubble from '@nextcloud/vue/components/NcCounterBubble'
import SelectConnectedGroups from '../../components/Group/SelectConnectedGroups.vue'
import RemoveSpace from '../../components/Workspace/RemoveSpace.vue'
import UserTable from '../../components/User/UserTable.vue'
import AddUsersDialog from '../../components/User/AddUsersDialog.vue'
import GroupIcon from '../../components/Group/GroupIcon.vue'
import HoverPopover from '../../components/HoverPopover.vue'
import NoUsers from '../../components/User/NoUsers.vue'

export default {
	name: 'WorkspaceDetails',
	components: {
		AddUsersDialog,
		EditWorkspace,
		GroupIcon,
		HoverPopover,
		NcActions,
		NcCounterBubble,
		NoUsers,
		NcActionButton,
		NcActionInput,
		SelectConnectedGroups,
		RemoveSpace,
		UserTable,
	},
	data() {
		return {
			createGroup: false, // true to display 'Create Group' ActionInput
			showSelectUsersModal: false, // true to display user selection Modal windows
			showDelWorkspaceModal: false,
			deleting: false,
			showSelectConnectedGroups: false,
			showEditWorkspaceModal: false,
			isESR: false,
			space: undefined,
			iconUrl: undefined,
		}
	},
	computed: {
		// The title to display at the top of the page
		title() {
			return this.$store.getters.getSpaceByNameOrId(this.$route.params.space).name
		},
		getQuota() {
			return this.$store.getters.convertQuotaForFrontend(this.$store.getters.getSpaceByNameOrId(this.$route.params.space).quota)
		},
		getQuotaHover() {
			return 'Quota : ' + this.getQuota
		},
	},
	beforeMount() {
		this.space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
		if (Object.keys(this.space.users).length === 0) {
			this.$store.dispatch('loadUsers', { space: this.space })
		} else {
			this.$store.dispatch('setNoUsers', { activated: false })
		}

		if (this.space.managers === null) {
			this.$store.dispatch('loadAdmins', { space: this.space })
		}
	},
	beforeUpdate() {
		this.space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
		// The space leaves the store a moment before the route changes
		if (!this.space) {
			return
		}
		if (Object.keys(this.space.users).length === 0) {
			this.$store.dispatch('loadUsers', { space: this.space })
		} else {
			this.$store.dispatch('setNoUsers', { activated: false })
		}
	},
	created() {
		const version = navigator.userAgent.split('Firefox/')[1]
		if (parseInt(version) < 91) {
			this.isESR = true
		}
	},
	methods: {
		// Deletes a space
		async deleteSpace() {
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			this.deleting = true
			const deleted = await this.$store.dispatch('deleteWorkspace', { space })
			this.deleting = false
			this.showDelWorkspaceModal = false
			if (deleted) {
				this.$router.push({ name: 'space.table' })
			}
		},
		onNewGroup(e) {
			// Hides ActionInput
			this.createGroup = false
			// Hide popup menu
			this.$refs.ncAction.opened = false

			// Don't accept empty names
			const gid = e.target[0].value
			if (!gid) {
				return
			}

			// Creates group
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			this.$store.dispatch('createGroup', { space, gid })
		},
		async openCreateGroupInput() {
			this.createGroup = true
			// The input is hidden by v-show until the next render, and $el is its <li> wrapper
			await this.$nextTick()
			this.$refs.createGroupInput.$el.querySelector('input').focus()
		},
		toggleShowDelWorkspaceModal() {
			this.showDelWorkspaceModal = !this.showDelWorkspaceModal
		},
		toggleShowConnectedGroups() {
			this.showSelectConnectedGroups = !this.showSelectConnectedGroups
		},
		toggleShowEditWorkspaceModal() {
			this.showEditWorkspaceModal = !this.showEditWorkspaceModal
		},
		showActionButtons() {
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			return this.$store.getters.canManageSpace(space, this.$root.$data)
		},
	},
}
</script>

<style>
.space-actions,
.space-color-picker,
.space-name,
.user-actions {
	display: flex;
}

@media only screen and (max-width: 900px) {
	.dialog-addusers-tabs .modal-wrapper .modal-container {
		max-height: 500px !important;
	}
}

.color-picker {
	margin: 0px;
}

.quota-bubble {
	margin-inline-start: calc(var(--default-grid-baseline) * 5) !important;
	min-width: 100px;
	max-width: 100px;
	font-size: var(--default-font-size) !important;
	line-height: 32px !important;
	padding: 0 calc(var(--default-grid-baseline) * 3) !important;
}

.quota-bubble-esr {
	margin-inline-start: calc(var(--default-grid-baseline) * 5) !important;
	min-width: 100px;
	max-width: 100% !important;
	font-size: var(--default-font-size) !important;
	line-height: 32px !important;
	padding: 0 calc(var(--default-grid-baseline) * 3) !important;
}

.space-name {
    width: 100%;
    flex-grow: 1;
    display: inline-flex;
    align-items: center;
}

.user-actions {
	flex-flow: row-reverse;
}

.modal-wrapper--small .modal-container {
	min-height: 12rem !important;
}

</style>
