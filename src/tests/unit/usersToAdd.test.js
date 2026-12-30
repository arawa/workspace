import { describe, expect, it } from 'vitest'
import { getUsersToAdd } from '../../services/usersToAdd.js'

describe('getUsersToAdd', () => {
	const space = { users: { member: {} } }
	const member = { uid: 'member', groups: ['SPACE-U-42', 'Équipe A/B'] }
	const stranger = { uid: 'stranger', groups: [] }
	const uids = (context) => getUsersToAdd([member, stranger], { space, selectedUsers: [], ...context }).map(({ uid }) => uid)

	it('leaves out the members of the workspace', () => {
		expect(uids({})).toEqual(['stranger'])
	})

	it('leaves out the members of the group', () => {
		expect(uids({ gid: 'SPACE-G-42-foo' })).toEqual(['member', 'stranger'])
		expect(uids({ gid: 'Équipe A/B' })).toEqual(['stranger'])
	})

	it('leaves out the users already selected', () => {
		expect(uids({ selectedUsers: [stranger] })).toEqual([])
	})
})
