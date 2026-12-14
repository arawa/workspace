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

import '@testing-library/cypress/add-commands'
import { addCommands } from '@nextcloud/e2e-test-server/cypress'
import { deleteAllSpaces } from './helpers.js'

addCommands()

// Known Cypress-only noise, see https://github.com/cypress-io/cypress/issues/20341
const isResizeObserverLoop = (err) => err.message.includes('ResizeObserver loop')

// The request of the avatars of @nextcloud/vue for the user status, aborted when a test leaves the
// page, ends in an error handler that reads the status of the missing response (e.response.status
// instead of e.response?.status in NcAvatar's fetchUserStatus)
const isAbortedUserStatus = (err) => err.name === 'TypeError'
	&& err.message.includes('status')
	&& Boolean(err.stack?.includes('fetchUserStatus'))

Cypress.on('uncaught:exception', (err) => !isResizeObserverLoop(err) && !isAbortedUserStatus(err))

// cypress open keeps the sessions of cy.login() across reruns, which the server may no
// longer accept: start each spec with fresh ones, as cypress run does
before(() => {
	Cypress.session.clearAllSavedSessions()
})

// The app only loads the first 25 workspaces, and on this branch cannot open the page of another
// one from its URL: each spec starts without the workspaces of the previous ones
before(() => {
	deleteAllSpaces()
})
