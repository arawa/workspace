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

import axios from '@nextcloud/axios'
import { PREFIX_MANAGER, PREFIX_USER } from '../constants.js'
import { generateUrl } from '@nextcloud/router'
import BadCreateError from '../Errors/BadCreateError.js'
import AddGroupToGroupfolderError from '../Errors/Groupfolders/AddGroupToGroupfolderError.js'
import showNotificationError, { showCreatingWorkspaceNotification } from './Notifications/NotificationError.js'

/**
 * @param {number[]} workspaceIds the workspaces to load the Workspace Managers of
 * @return {Promise} resolves with the managers keyed by workspace id
 */
export function getManagers(workspaceIds) {
	return axios.get(generateUrl('/apps/workspace/managers'), {
		params: { workspaceIds: workspaceIds.join(',') },
	})
}

/**
	* @param {string} spaceName it's a name for the space to create
	* @param {object} vueInstance it's an instance of vue
	* @return {object}
	*/
export function createSpace(spaceName, vueInstance = undefined) {
	const result = axios.post(generateUrl('/apps/workspace/spaces'),
		{
			spaceName,
		})
		.then(resp => {
			if (typeof (resp.data) !== 'object') {
				throw new Error('Error when creating a space, it\'s not an object type.')
			}

			return resp.data
		})
		.catch(error => {
			switch (error.status) {
			case 400:
				showCreatingWorkspaceNotification(error.response.data.title, error.response.data.message, 5000, error.response.data.args_message)
				break
			case 409:
				showNotificationError(error.response.data.title, error.response.data.message, 5000)
				break
			default:
				showNotificationError('Error to create a workspace', error.message, 5000)
				break
			}

			throw new BadCreateError(error)
		})
	return result
}

/**
 *
 * @param {number} spaceId id of space
 * @return {object}
 */
export function getUsers(spaceId) {
	const result = axios.get(generateUrl(`/apps/workspace/spaces/${spaceId}/users`))
		.then(resp => {
			return resp.data
		})
		.catch(error => {
			console.error('Impossible to get users from a workspace.', error)
			let errorMessage = t('workspace', "Can't load workspace users")
			if (error.response && error.response.data && error.response.data.message) {
				console.error(error.response.data.message)
				errorMessage += ': ' + error.response.data.message
			}
			throw new Error(errorMessage)
		})
	return result
}

/**
 * Get a workspace the user may use, as the list of workspaces gives it
 *
 * @param {number} spaceId id of space
 * @return {Promise<object>} the workspace, keyed by its name
 */
export function getSpace(spaceId) {
	return axios.get(generateUrl('/apps/workspace/spaces/{spaceId}', { spaceId }))
		.then(resp => resp.data)
}

/**
	* @param {string} spacename it's the name of the space which will create
	* @return {string}
	*/
export function deleteBlankSpacename(spacename) {
	return spacename.trim()
}

/**
 * @param {string} spaceId - workspace id as identifier
 * @param {object} groupfolder - groupfolder object
 * @return {object}
 */
export function transferUsersToUserGroup(spaceId, groupfolder) {
	const result = axios.post(generateUrl(`/apps/workspace/spaces/${spaceId}/transfer-users`),
		{
			groupfolder,
		})
		.then(resp => {
			return resp.data
		})
		.catch(error => {
			console.error('Error to transfer users', error)
		})
	return result
}

/**
 * @param {string} group it's the groupname to test
 * @return {boolean}
 */
export function isSpaceManagers(group) {
	const OLD_SPACE_MANAGER_REGEX = new RegExp('^' + PREFIX_MANAGER)

	return OLD_SPACE_MANAGER_REGEX.test(group) === true

}

/**
	* @param {string} group it's the groupname to test
	* @return {boolean}
	*/
export function isSpaceUsers(group) {
	const SPACE_USER_REGEX = new RegExp('^' + PREFIX_USER)
	return SPACE_USER_REGEX.test(group)
}

/**
 * @param {number} spaceId of a workspace
 * @param {string} gid it's an id (string format) of a group
 * @return {Promise}
 * @throws {AddGroupToGroupfolderError}
 */
export function addGroupToWorkspace(spaceId, gid) {
	return axios.post(generateUrl(`/apps/workspace/spaces/${spaceId}/group-attach`), {
		gid,
	})
		.then(resp => {
			return resp.data
		})
		.catch(error => {
			showNotificationError(
				t('workspace', 'Error adding group'),
				t('workspace', 'Impossible to attach the {gid} group to workspace. May be a problem with the connection?', { gid }),
				5000)
			console.error('Impossible to attach the group to workspace. May be a problem with the connection?', gid, error)
			throw new AddGroupToGroupfolderError('Error to add Space Manager group in the groupfolder')
		})
}

/**
 * @param {number} spaceId it's the id relative to workspace
 * @return {Promise}
 */
export function removeWorkspace(spaceId) {
	const result = axios.delete(generateUrl(`/apps/workspace/spaces/${spaceId}`))
		.then(resp => {
			console.info(`The workspace with the ${spaceId} id, is deleted.`)
			return resp.data
		})
		.catch(error => {
			console.error('Error to delete a workspace. May be a problem network?', error)
		})
	return result
}

/**
 *
 * @param {number} spaceId if of space
 * @param {string} newSpaceName new space name
 * @return {object}
 */
export function renameSpace(spaceId, newSpaceName) {
	const respFormat = {
		data: {},
	}
	respFormat.data.statuscode = 500
	respFormat.data.message = 'Rename the space is impossible.'

	newSpaceName = deleteBlankSpacename(newSpaceName)

	const respFormatFinal = axios.patch(generateUrl(`/apps/workspace/spaces/${spaceId}`),
		{
			newSpaceName,
		})
		.then(resp => {
			if (resp.data.statuscode === 400) {
				respFormat.data.statuscode = 400
				respFormat.data.space = null
				return respFormat
			}

			if (resp.data.statuscode === 204) {
				respFormat.data.statuscode = 204
				respFormat.data.space = newSpaceName
				respFormat.data.groups = resp.data.groups ?? {}
				return respFormat
			}

			return respFormat
		})
		.catch(error => {
			switch (error.status) {
			case 400:
				showCreatingWorkspaceNotification(error.response.data.title, error.response.data.message, 5000, error.response.data.args_message)
				break
			case 409:
				showNotificationError(error.response.data.title, error.response.data.message, 5000)
				break
			default:
				showNotificationError(t('workspace', 'Error to create a workspace'), error.message, 5000)
				break
			}
		})

	return respFormatFinal
}

/**
 * Get the folder URL for accessing files
 *
 * @param {number} spaceId is id for space
 * @return {object} { url: String, user_in_group: Bool }, Folder information : folder url and group membership
 */
export function getFolderUrl(spaceId) {
	const result = axios.get(generateUrl(`/apps/workspace/${spaceId}/folder`))
		.then(resp => {
			return resp.data
		})
		.catch(error => {
			console.error('Impossible to get the folder url', error)
		})
	return result
}
