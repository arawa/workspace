<!--
	@copyright Copyright (c) 2017 Arawa

	@author 2024 Baptiste Fotia <baptiste.fotia@arawa.fr>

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
	<div class="multiselect-area">
		<SearchSelect ref="userSelectInput"
			class="select-users-input"
			:filterBy="filterSearched"
			aria-label-combobox="select users"
			label="name"
			:loading="isLookingUpUsers"
			:multiple="false"
			:options="selectableUsers"
			:placeholder="t('workspace', 'Start typing to lookup users')"
			@option:selected="$emit('change', $event)"
			@close="selectableUsers=[]"
			@search="debounceLookupUsers">
			<template #option="option">
				<NcAvatar
					class="option-avatar"
					:displayName="option.name"
					:user="option.uid"
					:title="option.name"
					:showUserStatus="false"
					:disableMenu="true" />
				<div class="option-text">
					<p>{{ option.name }}</p>
					<small>{{ option.email }}</small>
				</div>
			</template>
		</SearchSelect>
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import showNotificationError from '../../services/Notifications/NotificationError.js'
import { getUsersToAdd } from '../../services/usersToAdd.js'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import SearchSelect from '../SearchSelect.vue'
import debounce from 'debounce'
import { t } from '@nextcloud/l10n'

export default {
	name: 'MultiSelectUsers',
	components: {
		NcAvatar,
		SearchSelect,
	},
	props: {
		allSelectedUsers: {
			type: Array,
			default: () => [], // All selected users from all searches
		},
	},
	data() {
		return {
			isLookingUpUsers: false, // True when we are looking up users
			selectableUsers: [], // Users matching a search term
			lastLookupId: 0, // Identifies the latest lookup, to ignore the answers of older ones
		}
	},
	mounted() {
		setTimeout(() => {
			const inputElement = this.$refs.userSelectInput.$el.querySelector('input')
			this.$nextTick(() => {
				inputElement.focus()
			})
		}, 100)
	},
	methods: {
		debounceLookupUsers: debounce(function(term) {
			this.lookupUsers(term)
		}, 500),
		lookupUsers(term) {
			// safeguard for initialisation
			if (term === undefined || term === '') {
				return
			}
			const space = this.$store.getters.getSpaceByNameOrId(this.$route.params.space)
			if (!space) {
				return
			}
			const spaceId = space.id
			const lookupId = ++this.lastLookupId
			// TODO: limit max results?
			this.isLookingUpUsers = true
			axios.post(generateUrl(`/apps/workspace/workspaces/${spaceId}/users/search`), { term })
				.then((resp) => {
					if (lookupId !== this.lastLookupId) {
						return
					}
					if (resp.status === 200) {
						const users = this.removeDuplicatedUsers(resp.data)
						const slug = this.$route.params.slug
						this.selectableUsers = getUsersToAdd(users, {
							space,
							gid: slug && decodeURIComponent(decodeURIComponent(slug)),
							selectedUsers: this.allSelectedUsers,
						})
					} else {
						const text = t('workspace', 'An error occurred while trying to lookup users.<br>Error: {error}', { error: resp.statusText })
						showNotificationError(t('workspace', 'Error'), text, 3000)
					}
				})
				.catch((e) => {
					console.error('Problem to search users', e)
					const text = t('workspace', 'Unable to search for users. Please try again or contact your administrator.')
					showNotificationError(t('workspace', 'Network error'), text, 3000)
				})
				.finally(() => {
					if (lookupId === this.lastLookupId) {
						this.isLookingUpUsers = false
					}
				})
		},
		removeDuplicatedUsers(users) {
			const usersWithoutDuplicated = Array.from(
				new Set(
					users.map(user => user.uid),
				),
			)
				.map(uid => users.find(user => user.uid === uid))

			return usersWithoutDuplicated
		},
		filterSearched(option, label, search) {
			const uid = option.uid.toLowerCase()
			const name = option.name.toLowerCase()
			const email = option.email?.toLowerCase()
			const searchTerm = search.toLowerCase()

			return uid.includes(searchTerm)
				|| name.includes(searchTerm)
				|| email?.includes(searchTerm)
		},
	},
}
</script>

<style scoped>
.select-users-input {
	width: 80%;
}

.option-text, .option-avatar {
	cursor: pointer;
}

</style>
