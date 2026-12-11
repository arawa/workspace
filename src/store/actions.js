/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
 *
 * @license AGPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

import { getUsers, getManagers, removeWorkspace } from '../services/spaceService.js'
import { generateUrl } from '@nextcloud/router'
import { PREFIX_DISPLAYNAME_SUBGROUP_SPACE } from '../constants.js'
import axios from '@nextcloud/axios'
import showNotificationError from '../services/Notifications/NotificationError.js'
import ManagerGroup from '../services/Groups/ManagerGroup.js'
import router from '../router.js'
import UserGroup from '../services/Groups/UserGroup.js'
import { alreadyExistsGroupName, encodeGid } from '../services/Groups/functions.js'
import { t } from '@nextcloud/l10n'

export default {

	// Adds a user to a group
	// The backend takes care of adding the user to the U- group, and Workspace Managers group if needed.
	addUserToGroup(context, { name, gid, user }) {
		// Update frontend
		context.commit('addUserToGroup', { name, gid, user })

		// Update backend and revert frontend changes if something fails
		const space = context.getters.getSpaceByNameOrId(name)
		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/groups/{gid}/users', { spaceId: space.id, gid: encodeGid(gid) })
		axios.post(url, {
			user: user.uid,
		}).then((resp) => {
			if (resp.status === 201) {
				// Everything went well, we can thus also add this user to the UGroup in the frontend
				context.commit('addUserToGroup', {
					name,
					gid: context.getters.UGroup(name),
					user,
				})
				// eslint-disable-next-line no-console
				console.log('User ' + user.name + ' added to group ' + gid)
			} else {
				// Restore frontend and inform user
				context.commit('removeUserFromGroup', { name, gid, user })
				const text = t('workspace', 'An error occurred while trying to add user') + user.name
				showNotificationError(t('workspace', 'Error'), text, 5000)
			}
		}).catch((e) => {
			// Restore frontend and inform user
			context.commit('removeUserFromGroup', { name, gid, user })
			console.error('Error : ' + e)
			console.error('e.message', e.message)
			console.error('e.name', e.name)
			console.error('e.lineNumber', e.lineNumber)
			console.error('e.columnNumber', e.columnNumber)
			console.error('e.stack', e.stack)
			const text = t('workspace', 'Unable to add {user_name} to the workspace. Please try again or contact your administrator.', { user_name: user.name })
			showNotificationError(t('workspace', 'Network error'), text, 4000)
		})
	},
	incrementGroupUserCount(context, { spaceName, gid }) {
		context.commit('INCREMENT_GROUP_USER_COUNT', { spaceName, gid })
	},
	incrementSpaceUserCount(context, { spaceName }) {
		context.commit('INCREMENT_SPACE_USERS_COUNT', { spaceName })
	},
	decrementGroupUserCount(context, { spaceName, gid }) {
		context.commit('DECREMENT_GROUP_USER_COUNT', { spaceName, gid })
	},
	decrementSpaceUserCount(context, { spaceName }) {
		context.commit('DECREMENT_SPACE_USERS_COUNT', { spaceName })
	},
	substractionSpaceUserCount(context, { spaceName, usersCount }) {
		context.commit('SUBSTRACTION_SPACE_USERS_COUNT', { spaceName, usersCount })
	},
	substractionGroupUserCount(context, { spaceName, gid, usersCount }) {
		context.commit('SUBSTRACTION_GROUP_USER_COUNT', { spaceName, gid, usersCount })
	},
	setCountWorkspaces(context, { count }) {
		context.commit('SET_COUNT_WORKSPACES', { count })
	},
	setCountTotalWorkspaces(context, { count }) {
		context.commit('SET_COUNT_TOTAL_WORKSPACES', { count })
	},
	setCountTotalWorkspacesByQuery(context, { count }) {
		context.commit('SET_COUNT_TOTAL_WORKSPACES_BY_QUERY', { count })
	},
	incrementCountTotalWorkspaces(context) {
		context.commit('INCREMENT_COUNT_TOTAL_WORKSPACES')
	},
	incrementCountTotalWorkspacesByQuery(context) {
		context.commit('INCREMENT_COUNT_TOTAL_WORKSPACES_BY_QUERY')
	},
	decrementCountTotalWorkspacesByQuery(context) {
		context.commit('DECREMENT_COUNT_TOTAL_WORKSPACES_BY_QUERY')
	},
	decrementCountTotalWorkspaces(context) {
		context.commit('DECREMENT_COUNT_TOTAL_WORKSPACES')
	},
	recountWorkspaces(context) {
		context.commit('RECOUNT_WORKSPACES')
	},
	incrementCountWorkspaces(context) {
		context.commit('INCREMENT_COUNT_WORKSPACES')
	},
	decrementCountWorkspaces(context) {
		context.commit('DECREMENT_COUNT_WORKSPACES')
	},
	incrementWorkspacePage(context) {
		context.commit('INCREMENT_WORKSPACE_PAGE')
	},
	initWorkspacePage(context) {
		context.commit('INIT_WORKSPACE_PAGE')
	},
	updateSearchWorkspace(context, { search }) {
		context.commit('UPDATE_SEARCH_WORKSPACE', { search })
	},
	setShowNextPage(context, { show }) {
		context.commit('SET_SHOW_NEXT_PAGE', { show })
	},
	resetNextPage(context) {
		context.commit('RESET_NEXT_PAGE')
	},
	// Creates a group and navigates to its details page
	createGroup(context, { space, gid }) {
		const displayName = `${PREFIX_DISPLAYNAME_SUBGROUP_SPACE}${gid}-${space.name}`

		if (alreadyExistsGroupName(space, displayName)) {
			showNotificationError(t('workspace', 'Duplication of groups'), t('workspace', 'The group already exists.'), 3000)
			return
		}

		// The backend chooses the group's id and attaches the group to the workspace
		axios.post(generateUrl('/apps/workspace/workspaces/{spaceId}/groups', { spaceId: space.id }),
			{
				name: gid,
			})
			.then((resp) => {
				const group = resp.data.group
				// Creates group in frontend
				context.commit('addGroupToSpace', {
					space,
					gid: group.gid,
					displayName: group.displayName,
					types: group.types,
					slug: group.slug,
				})
				// Navigates to the g roup's details page
				space.isOpen = true
				router.push({
					name: 'space.group.show',
					params: { space: space.id, slug: group.slug },
				})
				// eslint-disable-next-line no-console
				console.log('Group ' + group.gid + ' created')
			})
			.catch((e) => {
				// The backend explains a refusal in the first entry of the response
				const message = e.response?.data?.msg ?? e.response?.data?.[0] ?? e.message
				const text = t('workspace', 'A network error occurred while trying to create group {group}<br>Error: {error}', { error: message, group: gid })
				showNotificationError(t('workspace', 'Error'), text, 4000)
			})
	},
	// Deletes a group
	deleteGroup(context, { name, gid }) {
		const space = context.getters.getSpaceByNameOrId(name)

		// Deletes group from frontend
		context.commit('removeGroupFromSpace', { name, gid })

		// Naviagte back to home
		router.push({
			name: 'space.show',
			params: { space: space.id },
		})

		// Deletes group from backend
		axios.delete(generateUrl('/apps/workspace/workspaces/{spaceId}/groups/{gid}', { spaceId: space.id, gid: encodeGid(gid) }))
			.then((resp) => {
				if (resp.status === 200) {
					// eslint-disable-next-line no-console
					console.log('Group ' + gid + ' deleted')
				} else {
					context.commit('addGroupToSpace', { space, gid })
					const text = t('workspace', 'An error occurred while trying to delete group {group}<br>Error: {error}', { group: gid, error: resp.statusText })
					showNotificationError(t('workspace', 'Error'), text, 3000)
				}
			})
			.catch((e) => {
				console.error('Error deleting group', gid, e)
				context.commit('addGroupToSpace', { space, gid })
				const text = t('workspace', 'Unable to delete the group. Please try again or contact your administrator.')
				showNotificationError(t('workspace', 'Network error'), text, 3000)
			})
	},
	// Deletes a space
	removeSpace(context, { space }) {
		context.commit('deleteSpace', {
			space,
		})
	},
	// Deletes the workspace on the server, then from the store. Returns true when it is deleted.
	async deleteWorkspace(context, { space }) {
		const resp = await removeWorkspace(space.id)
		if (resp?.http?.statuscode !== 200) {
			showNotificationError(t('workspace', 'Error'), t('workspace', 'Unable to delete the workspace. Please try again or contact your administrator.'), 5000)
			return false
		}

		context.dispatch('removeSpace', { space })
		context.dispatch('decrementCountWorkspaces')
		context.dispatch('decrementCountTotalWorkspaces')
		context.dispatch('decrementCountTotalWorkspacesByQuery')
		return true
	},
	// Remove a user from a workspace
	removeUserFromWorkspace(context, { name, gid, user }) {
		const space = JSON.parse(JSON.stringify(context.getters.getSpaceByNameOrId(name)))
		const backupGroups = space.users[user.uid].groups

		context.commit('removeUserFromWorkspace', { name, user })

		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/users/{user}', { spaceId: space.id, user: user.uid })
		axios.delete(url).then((resp) => {
			if (resp.data.statuscode === 204) {
				// eslint-disable-next-line no-console
				console.log('User ' + user.name + ' removed from group ' + gid)
			} else {
				const text = t('workspace', 'An error occurred while removing user from group {group}<br>Error: {error}', { group: gid, error: resp.statusText })
				showNotificationError(t('workspace', 'Error'), text, 4000)
				context.commit('addUserToGroup', { name, gid, user })
			}
		}).catch((e) => {
			console.error('Error removing user from group', user.name, gid, e)
			const text = t('workspace', 'Unable to remove {user} from the workspace. Please try again or contact your administrator.', { user: user.name })
			showNotificationError(t('workspace', 'Error'), text, 4000)
			if (gid === UserGroup.getGid(space)) {
				backupGroups.forEach(group =>
					context.commit('addUserToGroup', { name, group, user }),
				)
			} else {
				context.commit('addUserToGroup', { name, gid, user })
			}
		})
	},
	// Removes a user from a group
	removeUserFromGroup(context, { name, gid, user }) {
		// It's a deep copy to copy the object and not the reference.
		// src: https://www.samanthaming.com/tidbits/70-3-ways-to-clone-objects/#shallow-clone-vs-deep-clone
		const space = JSON.parse(JSON.stringify(context.getters.getSpaceByNameOrId(name)))
		const backupGroups = space.users[user.uid].groups
		// Update frontend
		if (gid === UserGroup.getGid(space)) {
			context.commit('removeUserFromWorkspace', { name, user })
		} else {
			context.commit('removeUserFromGroup', { name, gid, user })
		}
		// Update backend and revert frontend changes if something fails
		let ressource = '/apps/workspace/workspaces/{spaceId}/groups/{gid}/users/{user}'
		if (gid.startsWith('SPACE-U')) {
			ressource += '?cascade=true'
		}
		const url = generateUrl(ressource, { spaceId: space.id, gid: encodeGid(gid), user: user.uid })
		axios.delete(url).then((resp) => {
			if (resp.data.statuscode === 204) {
				// eslint-disable-next-line no-console
				console.log('User ' + user.name + ' removed from group ' + gid)
			} else {
				const text = t('workspace', 'An error occurred while removing user from group {group}<br>Error: {error}', { group: gid, error: resp.statusText })
				showNotificationError(t('workspace', 'Error'), text, 4000)
				context.commit('addUserToGroup', { name, gid, user })
			}
		}).catch((e) => {
			console.error('Error removing user from group', user.name, gid, e)
			const text = t('workspace', 'Unable to remove {user} from the group. Please try again or contact your administrator.', { user: user.name })
			showNotificationError(t('workspace', 'Error'), text, 4000)
			if (gid === UserGroup.getGid(space)) {
				backupGroups.forEach(group =>
					context.commit('addUserToGroup', { name, group, user }),
				)
			} else {
				context.commit('addUserToGroup', { name, gid, user })
			}
		})
	},
	// Renames a group and navigates to its details page
	renameGroup(context, { name, gid, newGroupName }) {
		const space = context.getters.getSpaceByNameOrId(name)

		if (alreadyExistsGroupName(space, newGroupName)) {
			showNotificationError(t('workspace', 'Duplication of groups'), t('workspace', 'The group already exists.'), 3000)
			return
		}

		// Creates group in backend
		axios.patch(generateUrl('/apps/workspace/workspaces/{spaceId}/groups/{gid}', { spaceId: space.id, gid: encodeGid(gid) }), { newGroupName })
			.then((resp) => {
				if (resp.status === 200) {
					// Navigates to the group's details page
					space.isOpen = true
					// eslint-disable-next-line no-console
					console.log('Group ' + gid + ' renamed to ' + newGroupName)

					const groupname = Object.keys(resp.data)
					const group = resp.data[groupname]
					// Creates group in frontend
					context.commit('renameGroup', { name, group })
				}
			})
			.catch((e) => {
				console.error(e)
				showNotificationError(t('Error'), e.response.data, 4000)
			})
	},
	// Change a user's role from admin to user (or the opposite way)
	toggleUserRole(context, { name, user }) {
		const space = context.getters.getSpaceByNameOrId(name)
		if (context.getters.isSpaceAdmin(user, space)) {
			user.groups.splice(user.groups.indexOf(ManagerGroup.getGid(space)), 1)
			context.commit('DECREMENT_GROUP_USER_COUNT', {
				spaceName: space.name,
				gid: ManagerGroup.getGid(space),
			})
			context.commit('CHANGE_USER_ROLE', {
				spaceName: space.name,
				user,
				role: 'user',
			})
			context.commit('REMOVE_USER_MANAGER', {
				spaceName: space.name,
				user,
			})
		} else {
			user.groups.push(ManagerGroup.getGid(space))
			context.commit('INCREMENT_GROUP_USER_COUNT', {
				spaceName: space.name,
				gid: ManagerGroup.getGid(space),
			})
			context.commit('CHANGE_USER_ROLE', {
				spaceName: space.name,
				user,
				role: 'wm',
			})
			context.commit('ADD_USER_MANAGER', {
				spaceName: space.name,
				user,
			})
		}
		const spaceId = space.id
		const userId = user.uid
		context.commit('updateUser', { name, user })
		axios.patch(generateUrl('/apps/workspace/workspaces/{spaceId}/users/{userId}/role', { spaceId, userId }))
			.then((resp) => {
				if (resp.status === 200) {
					// eslint-disable-next-line no-console
					console.log('Role of user ' + user.name + ' changed')
				} else {
					// Revert action an inform user
					if (context.getters.isSpaceAdmin(user, space)) {
						user.groups.splice(user.groups.indexOf(ManagerGroup.getGid(space)), 1)
					} else {
						user.groups.push(ManagerGroup.getGid(space))
					}
					context.commit('updateUser', { name, user })
					const text = t('workspace', 'An error occurred while trying to change the role of user {user}.<br>Error: {error}', { user: user.name, error: resp.statusText })
					showNotificationError(t('workspace', 'Error'), text, 3000)
				}
			}).catch((e) => {
				// Revert action an inform user
				if (context.getters.isSpaceAdmin(user, space)) {
					user.groups.splice(user.groups.indexOf(ManagerGroup.getGid(space)), 1)
				} else {
					user.groups.push(ManagerGroup.getGid(space))
				}
				context.commit('updateUser', { name, user })
				console.error('Error changing role of user', user.name, e)
				const text = t('workspace', 'Unable to change the role of {user}. Please try again or contact your administrator.', { user: user.name })
				showNotificationError(t('workspace', 'Network error'), text, 3000)
			})
	},
	updateSpace(context, { space }) {
		context.commit('updateSpace', space)
	},
	removeConnectedGroup(context, { spaceId, gid, name }) {
		axios.delete(generateUrl('/apps/workspace/workspaces/{spaceId}/connected-groups/{gid}', { spaceId, gid: encodeGid(gid) }))
			.then((resp) => {
			})
			.catch((e) => {
				console.error('Error to Remove added group', e.message)
				console.error(e)
			})

		context.commit('removeAddedGroupFromSpace', { name, gid })

		// Naviagte back to home
		router.push({
			name: 'space.show',
			params: { space: spaceId },
		})
	},
	addConnectedGroupToWorkspace(context, { space, group }) {
		const result = axios.post(generateUrl('/apps/workspace/workspaces/{spaceId}/connected-groups', { spaceId: space.id }), {
			gid: group.gid,
		})
			.then(resp => {
				context.commit('addConnectedGroupToWorkspace', { space, group, slug: resp.data.slug })
				const users = resp.data.users
				const name = space.name
				for (const user in users) {
					if (users[user].is_connected === false) {
						context.commit('addUserToGroup', { name, gid: group.gid, user: users[user] })
						context.commit('INCREMENT_ADDED_GROUP_USER_COUNT', { spaceName: name, gid: group.gid })
						continue
					}

					const uid = users[user].uid
					const usersFromSpace = Object.keys(space.users)

					if (!usersFromSpace.includes(uid)) {
						context.commit('INCREMENT_GROUP_USER_COUNT', { spaceName: name, gid: UserGroup.getGid(space) })
						context.commit('INCREMENT_SPACE_USERS_COUNT', { spaceName: name })
					} else {
						// TODO: It's a little patch, we have to fix in the backend side.
						users[user].is_connected = false
					}

					context.commit('addUserToWorkspace', { name, user: users[user] })
					context.commit('addUserToGroup', { name, gid: group.gid, user: users[user] })
					context.commit('INCREMENT_ADDED_GROUP_USER_COUNT', { spaceName: name, gid: group.gid })

				}
				return resp.data
			})
			.catch(error => {
				console.error('Error to add connected group', error.message)
				console.error(error)
			})

		return result
	},
	setSpaceQuota(context, { name, quota }) {
		const space = context.getters.getSpaceByNameOrId(name)

		// Updates frontend only once the backend has accepted the new quota
		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/quota', { spaceId: space.id })
		return axios.patch(url, { quota })
			.then(resp => {
				if (resp.status === 200) {
					context.commit('setSpaceQuota', { name, quota })
				} else {
					const text = t('workspace', 'An error occurred while trying to update the workspace\'s quota.<br>Error: {error}', { error: resp.statusText })
					showNotificationError(t('workspace', 'Error'), text, 3000)
				}
			})
			.catch((e) => {
				console.error('Error updating workspace quota', e)
				const text = t('workspace', 'Unable to update the workspace\'s quota. Please try again or contact your administrator.')
				showNotificationError(t('workspace', 'Network error'), text, 3000)
			})
	},
	updateColor(context, { name, colorCode }) {
		context.commit('UPDATE_COLOR', { name, colorCode })
	},
	emptyGroupfolders(context) {
		context.commit('EMPTY_GROUPFOLDERS')
	},
	updateGroupfolders(context, { groupfolder }) {
		context.commit('UPDATE_GROUPFOLDERS', { groupfolder })
	},
	async addUsersFromCSV(context, { formData, spaceId }) {
		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/import-users/local', { spaceId })
		const resp = await axios({
			method: 'POST',
			url,
			data: formData,
		})
		return resp.data
	},
	async importCsvFromFiles(context, { formData, spaceId }) {
		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/import-users/files', { spaceId })
		const resp = await axios({
			method: 'POST',
			url,
			data: formData,
		})
		return resp.data
	},
	loadUsers(context, { space }) {
		context.commit('SET_LOADING_USERS_WAITING', ({ activated: false }))
		context.commit('SET_NO_USERS', ({ activated: false }))

		if (Object.keys(space.users).length === space.usersCount) {
			context.commit('SET_NO_USERS', ({ activated: true }))
			return
		}

		context.commit('SET_LOADING_USERS_WAITING', ({ activated: true }))

		getUsers(space.id)
			.then(users => {
				context.commit('SET_LOADING_USERS_WAITING', ({ activated: false }))
				context.commit('SET_NO_USERS', ({ activated: (Object.keys(users).length === 0) }))
				context.commit('UPDATE_USERS', {
					space,
					users,
				})
			})
			.catch(error => {
				console.error('Impossible to get users for the workspace.')
				console.error(error)
				showNotificationError(t('workspace', "Can't load workspace users"))
				context.commit('SET_LOADING_USERS_WAITING', ({ activated: false }))
				context.commit('SET_NO_USERS', ({ activated: true }))
			})
	},
	setNoUsers(context, { activated }) {
		context.commit('SET_NO_USERS', ({ activated }))
	},
	async loadAdmins(context, { space }) {
		const url = generateUrl('/apps/workspace/workspaces/{spaceId}/managers', { spaceId: space.id })
		axios.get(url)
			.then(response => {
				context.commit('addSpaceAdminUsers', { name: space.name, managers: response.data })
			})
			.catch(error => {
				console.error(error)
			})
	},
	async loadManagers(context, { workspaceIds }) {
		try {
			const { data } = await getManagers(workspaceIds)
			workspaceIds.forEach((id) => {
				const space = context.getters.getSpaceById(id)
				// Never overwrites managers loaded in the meantime, which are more complete.
				// A workspace left out by the server (not visible) gets no manager.
				if (space && space.managers === null) {
					context.commit('addSpaceAdminUsers', { name: space.name, managers: data[id] ?? [] })
				}
			})
		} catch (error) {
			console.error(error)
		}
	},
	addUserManager(context, { spaceName, user }) {
		context.commit('ADD_USER_MANAGER', { spaceName, user })
	},
}
