/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2026 Baptiste Fotia <baptiste.fotia@arawa.fr>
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

import { expect } from '@jest/globals'
import { showError } from '@nextcloud/dialogs'
import showNotificationError, { buildNotificationMessage } from '../../services/Notifications/NotificationError.js'

jest.mock('@nextcloud/dialogs', () => ({ showError: jest.fn() }))

describe('buildNotificationMessage', () => {
	it('puts the title and the text in their own paragraphs, both made safe', () => {
		const message = buildNotificationMessage('<img src=x onerror=alert(1)>Title', 'Line<br><b>bold</b>')
		const [title, text] = message.children

		expect(message.querySelector('img')).toBeNull()
		expect(title.textContent).toBe('Title')
		expect(text.querySelectorAll('br, b')).toHaveLength(2)
	})
})

describe('showNotificationError', () => {
	beforeEach(() => {
		showError.mockClear()
	})

	it('passes a DOM node to the toast, never an HTML string', () => {
		showNotificationError('Title', '<img src=x onerror=alert(1)>', 3000)

		expect(showError).toHaveBeenCalledTimes(1)
		const [message, options] = showError.mock.calls[0]
		expect(message).toBeInstanceOf(HTMLDivElement)
		expect(message.querySelector('img')).toBeNull()
		expect(options).toEqual({ timeout: 3000 })
	})
})
