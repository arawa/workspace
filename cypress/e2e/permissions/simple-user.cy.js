/**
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
 */

// A simple user is a member of the user group of a workspace, neither General Manager
// nor Workspace Manager. On this branch, only General Managers and Workspace Managers may
// use the pages of the app

import {
	addSpaceMember,
	createGeneralManager,
	createSpace,
	createSpaceMember,
	createUser,
	findSpace,
	GB,
	ocsUrl,
	randomName,
	requestAs,
	searchSpaces,
	serverPath,
	workspaceNavigation,
} from '../../support/helpers.js'

// What a simple user reads, in each language the tests run in
const labels = {
	en: {
		accessDenied: 'Access denied',
		accessDeniedDescription: 'You aren\'t allowed to access into this application !',
	},
	fr: {
		accessDenied: 'Accès refusé',
		accessDeniedDescription: 'Vous n\'êtes pas autorisé à accéder à cette application !',
	},
}

// Shared by every test. The General Manager only sets up the workspaces, so its language does not matter
let generalManager
let space

before(() => {
	createGeneralManager('en').then((user) => {
		generalManager = user
		createSpace(generalManager).then((created) => {
			space = created
		})
	})
})

for (const [language, label] of Object.entries(labels)) {
	describe(`Simple user (${language})`, () => {
		let member
		// A user in no workspace at all
		let outsider

		before(() => {
			createSpaceMember(generalManager, space, language).then((user) => {
				member = user
			})
			createUser(language).then((user) => {
				outsider = user
			})
		})

		// The app sends the user to its "Access denied" page, without its navigation
		const shouldDenyAccess = (user) => {
			cy.login(user)
			cy.visit('/apps/workspace/')

			cy.location('pathname').should('equal', serverPath('/apps/workspace/unauthorized'))
			cy.contains(label.accessDenied).should('be.visible')
			cy.contains(label.accessDeniedDescription).should('be.visible')
			workspaceNavigation().should('not.exist')
		}

		it('denies the app to a member of a workspace', () => {
			shouldDenyAccess(member)
		})

		it('denies the app to a user who is a member of no workspace', () => {
			shouldDenyAccess(outsider)
		})
	})
}

// The server refuses each change a simple user would send by hand: the pages hide these
// actions, which does not stop a request. Runs once, the language changes nothing there
describe('Simple user on the server', () => {
	const color = '#ff0000'
	const quota = GB
	let member
	// The fields of the workspace the requests would change, as the server saved them before
	// the request of the member. The other fields, such as its size, change on their own
	let savedSpace

	// The fields of the workspace the requests would change
	const changedFields = ({ name, color, quota }) => ({ name, color, quota })

	before(() => {
		createSpaceMember(generalManager, space, 'en').then((user) => {
			member = user
		})
	})

	// On this branch, WorkspaceAccessControlMiddleware stops every request of a user who is neither
	// General Manager nor Workspace Manager before the controller, and answers with the
	// "Access denied" page of the app and a 200 status, where main answers 403
	const shouldBeRefused = ({ status, body }) => {
		expect(status).to.equal(200)
		expect(body).to.include('id="canAccessApp" value="false"')
	}

	// Read before each test, so a change the server wrongly accepts only fails its own test
	beforeEach(() => {
		findSpace(generalManager, space).then((found) => {
			savedSpace = changedFields(found)
		})
	})

	// Each change through the routes of appinfo/routes.php, used by the pages, then through the OCS API
	const changes = {
		'the pages': {
			'rename the workspace': () => ['PATCH', `/apps/workspace/spaces/${space.id}`, { newSpaceName: randomName() }],
			'change the color of the workspace': () => ['POST', `/apps/workspace/workspaces/${space.id}/color`, { colorCode: color }],
			'change the quota of the workspace': () => ['POST', `/apps/workspace/spaces/${space.id}/quota`, { quota }],
		},
		'the OCS API': {
			'rename the workspace': () => ['PATCH', ocsUrl(`/spaces/${space.id}`), { name: randomName() }],
			'change the color of the workspace': () => ['PATCH', ocsUrl(`/spaces/${space.id}`), { color }],
			'change the quota of the workspace': () => ['PATCH', ocsUrl(`/spaces/${space.id}`), { quota }],
		},
	}

	for (const [api, requests] of Object.entries(changes)) {
		for (const [change, request] of Object.entries(requests)) {
			it(`refuses a member to ${change} through ${api}`, () => {
				requestAs(member, ...request()).then(shouldBeRefused)
				findSpace(generalManager, space).then(changedFields).should('deep.equal', savedSpace)
			})
		}
	}

	// The deletion of a workspace made for each test, so one the server wrongly deletes leaves
	// the other tests their workspace
	const deletions = {
		'the pages': (id) => ['DELETE', `/apps/workspace/spaces/${id}`],
		'the OCS API': (id) => ['DELETE', ocsUrl(`/spaces/${id}`)],
	}

	for (const [api, request] of Object.entries(deletions)) {
		it(`refuses a member to delete the workspace through ${api}`, () => {
			createSpace(generalManager).then((deleted) => {
				addSpaceMember(generalManager, deleted, member)
				requestAs(member, ...request(deleted.id)).then(shouldBeRefused)
				findSpace(generalManager, deleted).its('id').should('equal', deleted.id)
			})
		})
	}

	it('refuses a member to create a workspace through the OCS API', () => {
		const name = randomName()
		requestAs(member, 'POST', ocsUrl('/spaces'), { name }).then(shouldBeRefused)
		searchSpaces(generalManager, name).should('be.empty')
	})
})
