/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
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
 *
 */

import { beforeEach, describe, expect, it } from 'vitest'
import { addGroupToWorkspace, getSpace, transferUsersToUserGroup } from '../../services/spaceService.js'
import { showError } from '@nextcloud/dialogs'
import axios from '@nextcloud/axios'

describe('transferUsersToUserGroup method', () => {
	beforeEach(() => {
		axios.mockClear()
	})

	const responseGroupfolder = {
		id: 1,
		mount_point: 'TeamA',
		groups: {
			dev: 31,
			sysadmin: 31,
		},
		quota: 5368709120,
		size: 0,
		acl: true,
		manage: [
			{
				type: 'group',
				id: 'dev',
				displayname: 'dev',
			},
			{
				type: 'user',
				id: 'user3',
				displayname: 'user3',
			},
			{
				type: 'user',
				id: 'user4',
				displayname: 'user4',
			},
		],
	}

	const responseMockedValue = {
		data: {
			groups: {
				'SPACE-GE1': {
					gid: 'SPACE-GE-1',
					displayName: 'GE-1',
				},
				'SPACE-U1': {
					gid: 'SPACE-U-1',
					displayName: 'U-1',
				},
				dev: {
					gid: 'dev',
					displayName: 'dev',
				},
				sysadmin: {
					gid: 'sysadmin',
					displayName: 'sysadmin',
				},
			},
			users: {
				alice: {
					uid: 'alice',
					name: 'alice',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-GE-1',
						'SPACE-U-1',
						'dev',
					],
					role: 'wm',
				},
				bob: {
					uid: 'bob',
					name: 'bob',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-GE-1',
						'SPACE-U-1',
						'dev',
					],
					role: 'wm',
				},
				jane: {
					uid: 'jane',
					name: 'jane',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-GE-1',
						'SPACE-U-1',
						'dev',
					],
					role: 'wm',
				},
				user2: {
					uid: 'user2',
					name: 'user2',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-U-1',
						'sysadmin',
					],
					role: 'user',
				},
				user3: {
					uid: 'user3',
					name: 'user3',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-U-1',
						'sysadmin',
					],
					role: 'user',
				},
				user4: {
					uid: 'user4',
					name: 'user4',
					email: null,
					subtitle: null,
					groups: [
						'SPACE-U-1',
						'sysadmin',
					],
					role: 'user',
				},
			},
		},
	}

	it('Return object type', async () => {

		axios.post.mockResolvedValue(responseMockedValue)
		const result = await transferUsersToUserGroup('1', responseGroupfolder)

		expect(typeof (result)).toEqual('object')
	})

	it('Is not undefined', () => {
		axios.post.mockResolvedValue(responseMockedValue)

		const result = transferUsersToUserGroup('1', responseGroupfolder)

		expect(result).not.toBe(undefined)
	})
})

describe('getSpace method', () => {
	beforeEach(() => {
		axios.get.mockClear()
	})

	it('Returns the workspace keyed by its name', async () => {
		axios.get.mockResolvedValue({ data: { Espace01: { id: 42, name: 'Espace01' } } })

		const result = await getSpace(42)

		expect(axios.get).toHaveBeenCalledWith(expect.stringContaining('/apps/workspace/spaces/42'))
		expect(result).toEqual({ Espace01: { id: 42, name: 'Espace01' } })
	})

	it('Rejects when the server does not find the workspace', async () => {
		axios.get.mockRejectedValue(new Error('Request failed with status code 404'))

		await expect(getSpace(42)).rejects.toThrow('404')
	})
})

describe('addGroupToWorkspace method', () => {
	beforeEach(() => {
		showError.mockClear()
	})

	it('Shows the title and message the server sent', async () => {
		axios.post.mockRejectedValue({
			response: {
				data: {
					title: 'Error attaching the group',
					message: 'The group could not be checked, so it was not attached.',
				},
			},
		})

		await expect(addGroupToWorkspace(1, 'SPACE-G-HR-1')).rejects.toThrow()

		const html = showError.mock.calls[0][0]
		expect(html).toContain('Error attaching the group')
		expect(html).toContain('The group could not be checked, so it was not attached.')
		expect(html).not.toContain('Error groups')
	})

	it('Keeps the generic message when the server sent none', async () => {
		axios.post.mockRejectedValue({ response: { data: ['The group SPACE-G-HR-1 cannot be attached to a workspace'] } })

		await expect(addGroupToWorkspace(1, 'SPACE-G-HR-1')).rejects.toThrow()

		const html = showError.mock.calls[0][0]
		expect(html).toContain('Error groups')
		expect(html).toContain('Impossible to attach the {gid} group to workspace.')
	})

	it('Keeps the generic message on a network error', async () => {
		axios.post.mockRejectedValue(new Error('Network Error'))

		await expect(addGroupToWorkspace(1, 'SPACE-G-HR-1')).rejects.toThrow()

		expect(showError.mock.calls[0][0]).toContain('Error groups')
	})
})
