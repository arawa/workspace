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
	<div>
		<ul v-if="users.length" class="user-list">
			<!-- NcListItem always renders a link: a click on it must do nothing -->
			<NcListItem v-for="user in users"
				:key="user.uid"
				:class="isManager(user) ? 'user-admin' : 'user-simple'"
				:name="user.name"
				:forceDisplayActions="true"
				:forceMenu="!space.currentUserIsSimpleUser"
				@click.prevent>
				<template #icon>
					<lazy-component :key="user.uid + '-avatar'" class="user-avatar">
						<NcAvatar :displayName="user.name"
							:user="user.uid"
							:disableMenu="true"
							:showUserStatus="false" />
					</lazy-component>
				</template>
				<template #subname>
					{{ user.email }}
				</template>
				<template #details>
					<div class="user-details">
						<HoverPopover v-slot="{ attrs }" :text="getRoleHover(user)">
							<NcCounterBubble v-bind="attrs"
								class="user-role"
								type="outlined"
								:raw="true"
								:count="t('workspace', isManager(user) ? 'wm' : 'user')" />
						</HoverPopover>
						<div class="group-list">
							<NcChip v-for="gid in sortedGroups([...user.groups])"
								:key="gid"
								noClose
								variant="tertiary"
								:title="$store.getters.groupName(space.name, gid)"
								:text="$store.getters.groupName(space.name, gid)" />
						</div>
					</div>
				</template>
				<template #actions>
					<NcActionButton v-if="user.profile !== undefined"
						icon="icon-user"
						:closeAfterClick="true"
						@click="viewProfile(user)">
						{{ t('workspace', 'View profile') }}
					</NcActionButton>
					<NcActionButton v-if="canManage && isManager(user) && !isCurrentUserWorkspaceManager(user)"
						icon="icon-close"
						:closeAfterClick="true"
						@click="toggleUserRole(user)">
						{{ t('workspace', 'Remove WM rights') }}
					</NcActionButton>
					<NcActionButton v-else-if="canManage && !isManager(user)"
						:closeAfterClick="true"
						@click="toggleUserRole(user)">
						<template #icon>
							<AccountCog :size="20" />
						</template>
						{{ t('workspace', 'Assign as WM') }}
					</NcActionButton>
					<NcActionButton v-if="canManage && !$store.getters.isFromAddedGroups(user, space) && !isCurrentUserWorkspaceManager(user)"
						icon="icon-delete"
						:closeAfterClick="true"
						@click="deleteUser(user)">
						{{ t('workspace', 'Remove user') }}
					</NcActionButton>
					<NcActionButton v-if="canManage && $route.params.slug !== undefined && isSubgroup"
						icon="icon-close"
						:closeAfterClick="true"
						@click="removeFromGroup(user)">
						{{ t('workspace', 'Remove from group') }}
					</NcActionButton>
				</template>
			</NcListItem>
		</ul>
		<NoUsers v-else />
	</div>
</template>

<script>
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import NcChip from '@nextcloud/vue/components/NcChip'
import NcCounterBubble from '@nextcloud/vue/components/NcCounterBubble'
import NcListItem from '@nextcloud/vue/components/NcListItem'
import HoverPopover from '../HoverPopover.vue'
import NoUsers from './NoUsers.vue'
import UserGroup from '../../services/Groups/UserGroup.js'
import AccountCog from 'vue-material-design-icons/AccountCog.vue'
import ManagerGroup from '../../services/Groups/ManagerGroup.js'
import { getLocale } from '@nextcloud/l10n'

export default {
	name: 'UserTable',
	components: {
		HoverPopover,
		NcActionButton,
		NcAvatar,
		NcChip,
		NcCounterBubble,
		NcListItem,
		NoUsers,
		AccountCog,
	},
	computed: {
		space() {
			return this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
		},
		canManage() {
			return this.$store.getters.canManageSpace(this.space, this.$root.$data)
		},
		managerGid() {
			return ManagerGroup.getGid(this.space)
		},
		userGid() {
			return UserGroup.getGid(this.space)
		},
		// The users to show, the Workspace Managers first: those of the workspace, or those of
		// the group on its page
		users() {
			let users = Object.values(this.space.users)
			if (this.$route.params.slug !== undefined) {
				const group = decodeURIComponent(decodeURIComponent(this.$route.params.slug))
				users = users.filter((user) => user.groups.includes(group))
			}

			return users.sort((a, b) => this.isManager(b) - this.isManager(a) || a.name.localeCompare(b.name))
		},
		isSubgroup() {
			if (decodeURIComponent(decodeURIComponent(this.$route.params.slug)).startsWith('SPACE-G-')) {
				return true
			}

			// old legacy local G-
			const groupName = this.$store.getters.groupName(this.$route.params.space, decodeURIComponent(decodeURIComponent(this.$route.params.slug)))

			return groupName.startsWith('G-')
		},
	},
	methods: {
		isManager(user) {
			return user.groups.includes(this.managerGid)
		},
		getRoleHover(user) {
			const role = this.isManager(user)
				? t('workspace', 'Workspace Manager')
				: t('workspace', 'User')
			return `${t('workspace', 'Role')} : ${role}`
		},
		isCurrentUserWorkspaceManager(user) {
			return this.$root.$data.userSession === user.uid
		},
		sortedGroups(groups) {
			groups.sort((groupCurrent, groupNext) => {
				// Makes sure the U- group is first in the list
				// These tests must happen before the tests for the GE- group
				if (groupCurrent === this.userGid) {
					return -1
				}
				if (groupNext === this.userGid) {
					return 1
				}
				// Makes sure the GE- group is second in the list
				// These tests must be done after the tests for the U- group
				if (groupCurrent === this.managerGid) {
					return -1
				}
				if (groupNext === this.managerGid) {
					return 1
				}

				// Normal locale based sort
				// Some javascript engines don't support localCompare's locales
				// and options arguments.
				// This is especially the case of the mocha test framework
				try {
					return groupCurrent.localeCompare(groupNext, getLocale(), {
						sensitivity: 'base',
						ignorePunctuation: true,
					})
				} catch (e) {
					return groupCurrent.localeCompare(groupNext)
				}
			})
			return groups
		},
		// Removes a user from a workspace
		deleteUser(user) {
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			this.$store.dispatch('removeUserFromWorkspace', {
				name: space.name,
				gid: UserGroup.getGid(space),
				user,
			})
			user.groups.forEach((gid) => {
				this.$store.dispatch('decrementGroupUserCount', {
					spaceName: space.name,
					gid,
				})
			})
			this.$store.dispatch('decrementSpaceUserCount', {
				spaceName: space.name,
			})
			if (Object.keys(space.users).length === 0) {
				this.$store.dispatch('setNoUsers', { activated: true })
			}
		},
		// Makes user an admin or a simple user
		toggleUserRole(user) {
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			const name = space.name
			this.$store.dispatch('toggleUserRole', {
				name,
				user,
			})
			if (user.is_connected) {
				this.$store.commit('TOGGLE_USER_CONNECTED', { name: space.name, user })
				this.$store.dispatch('addUserToGroup', {
					name,
					gid: UserGroup.getGid(space),
					user,
				})
			}
		},
		// Removes a user from a group
		removeFromGroup(user) {
			const gid = decodeURIComponent(this.$route.params.slug)
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			this.$store.dispatch('removeUserFromGroup', {
				name: space.name,
				gid,
				user,
			})
			this.$store.dispatch('decrementGroupUserCount', {
				spaceName: space.name,
				gid,
			})
			if (gid.startsWith('SPACE-GE')) {
				this.$store.dispatch('decrementGroupUserCount', {
					spaceName: space.name,
					gid: ManagerGroup.getGid(space),
				})
			}
			if (gid.startsWith('SPACE-U')) {
				this.$store.dispatch('decrementGroupUserCount', {
					spaceName: space.name,
					gid: UserGroup.getGid(space),
				})
				this.$store.dispatch('decrementSpaceUserCount', {
					spaceName: space.name,
				})
			}
		},
		viewProfile(user) {
			window.location.href = user.profile
		},
	},
}
</script>

<style scoped>
.user-list :deep(.user-admin) {
	background-color: var(--color-primary-light);
	/* One rounded shape for each item, under that of the item when hovered */
	background-clip: content-box;
	border-radius: calc(var(--border-radius-element) + var(--default-grid-baseline));
}

.user-avatar {
	flex-shrink: 0;
	/* Keeps the place of an avatar not loaded yet */
	width: var(--default-clickable-area);
	height: var(--default-clickable-area);
}

/* A click on an item does nothing */
.user-list :deep(.list-item),
.user-list :deep(.list-item__anchor),
.user-list :deep(.list-item__anchor *) {
	cursor: default;
}

/* An item grows with the groups of its user, instead of cutting them off */
.user-list :deep(.list-item__anchor) {
	/* Never wider than the list, for the groups to wrap */
	flex: 1 1 0;
	height: auto;
	min-height: var(--list-item-height);
}

/* The same width for every item, to align the roles and the groups */
.user-list :deep(.list-item-content__details) {
	flex: 0 0 60%;
	align-items: stretch;
	justify-content: center;
}

.user-details {
	display: grid;
	grid-template-columns: 5rem minmax(0, 1fr);
	align-items: center;
	gap: var(--default-grid-baseline);
}

.group-list {
	display: flex;
	flex-wrap: wrap;
	gap: var(--default-grid-baseline);
}

.group-list .nc-chip {
	min-width: 0;
	/* Stands out on the colored items of the managers too */
	border: 1px solid var(--color-border-dark);
	background-color: var(--color-main-background);
	color: var(--color-main-text);
}

/* The role and the groups go under the name */
@media only screen and (max-width: 700px) {
	.user-list :deep(.list-item-content) {
		flex-wrap: wrap;
		row-gap: var(--default-grid-baseline);
	}

	.user-list :deep(.list-item-content__main),
	.user-list :deep(.list-item-content__details) {
		flex: 0 0 100%;
	}

	.user-list :deep(.list-item-details__details) {
		margin-inline: 0 !important;
	}

	.user-details {
		grid-template-columns: auto minmax(0, 1fr);
		align-items: start;
	}
}
</style>
