/*!
 * @copyright Copyright (c) 2026 Arawa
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

import { describe, expect, it } from 'vitest'
import { shallowMount } from '@vue/test-utils'
import UserTable from '../../components/User/UserTable.vue'
import store from '../../store/index.js'

const user = (uid, groups = []) => ({ uid, name: uid, profile: `/u/${uid}`, groups: ['SPACE-U-1', ...groups] })

store.commit('setSpaces', {
	spaces: {
		Espace01: {
			id: 1,
			name: 'Espace01',
			groups: { 'SPACE-GE-1': { gid: 'SPACE-GE-1' }, 'SPACE-U-1': { gid: 'SPACE-U-1' } },
			added_groups: {},
			users: {
				zoe: user('zoe', ['SPACE-GE-1']),
				bruno: user('bruno', ['SPACE-G-1-team']),
				yann: user('yann'),
				adam: user('adam', ['SPACE-GE-1']),
			},
		},
	},
})

const mountTable = (params = {}, stubs = {}) => shallowMount(UserTable, {
	global: {
		plugins: [store],
		mocks: {
			$route: { params: { space: '1', ...params } },
		},
		stubs: { 'lazy-component': true, ...stubs },
	},
})
const names = (wrapper) => wrapper.vm.users.map(({ name }) => name)

describe('List of users', () => {
	it('lists the Workspace Managers first, then the members, each sorted by name', () => {
		expect(names(mountTable())).toEqual(['adam', 'zoe', 'bruno', 'yann'])
	})

	it('only lists the users of the group on its page', () => {
		expect(names(mountTable({ slug: 'SPACE-G-1-team' }))).toEqual(['bruno'])
	})

	it('only offers a member to view the profiles on the page of a group', () => {
		const stubs = { NcListItem: false, NcActionButton: { template: '<button><slot /></button>' } }

		const texts = mountTable({ slug: 'SPACE-G-1-team' }, stubs).findAll('.user-list button').map((button) => button.text())

		expect(texts.filter(Boolean)).toEqual(['View profile'])
	})
})
