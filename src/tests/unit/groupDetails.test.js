import { describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'
import GroupDetails from '../../views/Group/GroupDetails.vue'

describe('GroupDetails', () => {
	it('loads the users again only when the group of another workspace is opened', async () => {
		const spaces = {
			1: { id: 1, name: 'A', managers: {} },
			2: { id: 2, name: 'B', managers: null },
		}
		const $store = {
			state: { loadingUsersWaiting: false },
			getters: {
				getSpaceByNameOrId: (id) => spaces[id],
				groupName: (id, gid) => gid,
				isGEorUGroup: () => false,
				isSpaceAddedGroup: () => false,
			},
			dispatch: vi.fn(),
		}
		const router = createRouter({
			history: createMemoryHistory(),
			routes: [{ path: '/group/:space/:slug', component: GroupDetails }],
		})
		await router.push('/group/1/foo')
		mount(RouterView, {
			global: {
				plugins: [router],
				mocks: { $store },
				stubs: { GroupIcon: true, UserTable: true },
			},
		})
		await flushPromises()
		expect($store.dispatch.mock.calls).toEqual([['loadUsers', { space: spaces[1] }]])

		$store.dispatch.mockClear()
		await router.push('/group/1/bar')
		expect($store.dispatch).not.toHaveBeenCalled()

		await router.push('/group/2/foo')
		expect($store.dispatch.mock.calls).toEqual([
			['loadUsers', { space: spaces[2] }],
			['loadAdmins', { space: spaces[2] }],
		])
	})
})
