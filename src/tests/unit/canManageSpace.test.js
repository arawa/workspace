import { describe, expect, it } from 'vitest'
import store from '../../store/index.js'

describe('canManageSpace getter', () => {
	const space = {
		id: 42,
		groups: { 'SPACE-GE-42': {}, 'SPACE-U-42': {} },
		users: {
			manager: { uid: 'manager', groups: ['SPACE-GE-42', 'SPACE-U-42'] },
			member: { uid: 'member', groups: ['SPACE-U-42'] },
		},
	}
	const canManageSpace = (userSession, isUserGeneralAdmin) => store.getters.canManageSpace(space, { userSession, isUserGeneralAdmin })

	it('allows a General Manager, member of the workspace or not', () => {
		expect(canManageSpace('member', true)).toBe(true)
		expect(canManageSpace('stranger', true)).toBe(true)
	})

	it('allows a Workspace Manager of the workspace', () => {
		expect(canManageSpace('manager', false)).toBe(true)
	})

	it('refuses a simple member and a stranger', () => {
		expect(canManageSpace('member', false)).toBe(false)
		expect(canManageSpace('stranger', false)).toBe(false)
	})
})
