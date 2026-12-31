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
	<div class="main-div">
		<div class="header" />
		<div v-if="Object.keys($store.state.spaces).length">
			<ul class="workspace-list">
				<NcListItem v-for="space in $store.state.spaces"
					:key="'space-item-' + space.id"
					:name="space.name"
					:to="{ name: 'hub.home', params: { spaceId: space.id } }"
					:forceDisplayActions="$root.$data.isUserGeneralAdmin">
					<template #icon>
						<div class="color-dot" :style="{ backgroundColor: space.color }" />
					</template>
					<template #subname>
						{{ t('workspace', 'Quota') }} : {{ getQuota(space.quota) }}
					</template>
					<template #details>
						<lazy-component :key="space.id + '-avatars'"
							class="admin-avatars"
							role="group"
							:title="t('workspace', 'Workspace Managers')"
							@show="initAdmins(space.id)">
							<div class="avatars">
								<NcAvatar v-for="user in getFirstTenWorkspaceManagerUsers(space.name)"
									:key="user.uid"
									:displayName="user.name"
									:disableMenu="true"
									:showUserStatus="false"
									:user="user.uid" />
							</div>
							<div v-if="countWorkspaceManagerUsersAboveThreshold(space.name) > 0"
								class="bubble-more-users">
								+{{ countWorkspaceManagerUsersAboveThreshold(space.name) }}
							</div>
						</lazy-component>
					</template>
					<template v-if="$root.$data.isUserGeneralAdmin" #actions>
						<NcActionButton
							:closeAfterClick="true"
							@click="editedSpace = space">
							<template #icon>
								<NcIconSvgWrapper :path="mdiPencil" />
							</template>
							{{ t('workspace', 'Edit the workspace') }}
						</NcActionButton>
						<NcActionButton
							:closeAfterClick="true"
							@click="deletedSpace = space">
							<template #icon>
								<NcIconSvgWrapper :path="mdiDelete" />
							</template>
							{{ t('workspace', 'Delete space') }}
						</NcActionButton>
					</template>
				</NcListItem>
			</ul>
			<PageLoader v-if="nextPage"
				v-element-visibility="next"
				:message="messageLoader" />
			<ListFooter v-if="isFullyLoaded">
				<span>{{ t('workspace', '{totalAccount} workspaces', { totalAccount: $store.getters.countTotalWorkspacesByQuery }) }}</span>
			</ListFooter>
		</div>
		<EditWorkspace v-if="editedSpace"
			:space="editedSpace"
			@close="editedSpace = null" />
		<RemoveSpace v-if="deletedSpace"
			:spaceName="deletedSpace.name"
			:deleting="deleting"
			@close="deletedSpace = null"
			@handle-delete="deleteSpace" />
		<WorkspaceContentEmpty v-if="noWorkspaceForSearch"
			:message="t('workspace', 'No workspaces found')" />
		<WorkspaceContentEmpty v-else-if="hasNoWorkspaces"
			:message="t('workspace', 'You have not yet created any workspace')" />
	</div>
</template>

<script>
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import { mdiDelete, mdiPencil } from '@mdi/js'
import EditWorkspace from '../../components/Workspace/EditWorkspace.vue'
import RemoveSpace from '../../components/Workspace/RemoveSpace.vue'
import ListFooter from '../../components/ListFooter.vue'
import PageLoader from '../../components/PageLoader.vue'
import { WorkspacesLoader } from '../../mixins/WorkspacesLoader.mixin.js'
import WorkspaceContentEmpty from '../../components/Content/Empty/WorkspaceContentEmpty.vue'

const MANAGERS_BATCH_DELAY = 250

export default {
	name: 'WorkspaceList',
	components: {
		EditWorkspace,
		ListFooter,
		NcActionButton,
		NcAvatar,
		NcIconSvgWrapper,
		NcListItem,
		PageLoader,
		RemoveSpace,
		WorkspaceContentEmpty,
	},
	mixins: [WorkspacesLoader],
	data() {
		return {
			mdiDelete,
			mdiPencil,
			editedSpace: null,
			deletedSpace: null,
			deleting: false,
		}
	},
	computed: {
		noWorkspaceForSearch() {
			return this.$store.state.countTotalWorkspaces === 0
				&& (this.$store.state.searchWorkspace !== null && this.$store.state.searchWorkspace !== '')
		},
		hasNoWorkspaces() {
			return this.$store.state.countTotalWorkspaces === 0
		},
		isFullyLoaded() {
			return this.$store.state.countWorkspaces === this.$store.getters.countTotalWorkspacesByQuery
		},
	},
	watch: {
		// A search or the next page replaces the workspaces with ones whose managers are not
		// loaded, and the rows already shown do not ask for them again until the page scrolls
		'$store.state.spaces': function() {
			this.$nextTick(() => this.$Lazyload.lazyLoadHandler())
		},
	},
	created() {
		this.pendingWorkspaceIds = new Set()
		// Ids queued or awaiting an answer: a refresh of the lazy loading must not ask for them again
		this.requestedWorkspaceIds = new Set()
		this.flushTimer = null
	},
	beforeUnmount() {
		clearTimeout(this.flushTimer)
	},
	beforeMount() {
		if (this.$store.getters.countWorkspaces < this.$store.getters.countTotalWorkspacesByQuery) {
			this.showNextPage()
		}
	},
	methods: {
		async deleteSpace() {
			this.deleting = true
			await this.$store.dispatch('deleteWorkspace', { space: this.deletedSpace })
			this.deleting = false
			this.deletedSpace = null
		},
		getQuota(quota) {
			return this.$store.getters.convertQuotaForFrontend(quota)
		},
		initAdmins(id) {
			const space = this.$store.getters.getSpaceById(id)
			if (!space || space.managers !== null || Object.keys(space.users).length > 0 || this.requestedWorkspaceIds.has(id)) {
				return
			}
			this.requestedWorkspaceIds.add(id)
			this.pendingWorkspaceIds.add(id)
			// The window opens at the first row shown and does not restart: the rows
			// shown together share one request, and none waits more than MANAGERS_BATCH_DELAY
			this.flushTimer ??= setTimeout(() => this.loadPendingManagers(), MANAGERS_BATCH_DELAY)
		},
		loadPendingManagers() {
			this.flushTimer = null
			const workspaceIds = [...this.pendingWorkspaceIds]
			this.pendingWorkspaceIds.clear()
			this.$store.dispatch('loadManagers', { workspaceIds })
				.finally(() => workspaceIds.forEach((id) => this.requestedWorkspaceIds.delete(id)))
		},
		getFirstTenWorkspaceManagerUsers(spacename) {
			return this.$store.getters.getFirstTenWorkspaceManagerUsers(spacename)
		},
		countWorkspaceManagerUsersAboveThreshold(spacename) {
			return this.$store.getters.countWorkspaceManagerUsersAboveThreshold(spacename)
		},
	},
}
</script>

<style scoped>
.admin-avatars {
	display: flex;
	align-items: center;
	/* The height of a list item, to center the avatars in it */
	min-height: 2lh;
	gap: 2px;
	/* Leaves room for the name of the workspace on small screens */
	max-width: 40vw;
}

.avatars {
	display: flex;
	gap: 2px;
	/* Cuts the avatars off on small screens, but never the number of the other managers */
	overflow: hidden;
}

.bubble-more-users {
	flex-shrink: 0;
	height: 32px;
	width: 32px;
	border-radius: 50%;
	background-color: var(--color-primary-light);
	display: flex;
	align-items: center;
	justify-content: center;
	color: var(--color-primary);
}

.main-div {
	display: flex;
	flex-direction: column;
}
</style>
