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

import { describe, expect, it } from 'vitest'
import { toSafeNodes } from '../../services/Notifications/SafeMessage.js'

/**
 * @param {string} message message to render
 * @return {HTMLDivElement}
 */
function render(message) {
	const container = document.createElement('div')
	container.append(toSafeNodes(message))
	return container
}

describe('toSafeNodes', () => {
	it('keeps line breaks and bold text', () => {
		const container = render('Check these users:<br>- <b>alice</b>')

		expect(container.querySelectorAll('br')).toHaveLength(1)
		expect(container.querySelector('b').textContent).toBe('alice')
		expect(container.textContent).toBe('Check these users:- alice')
	})

	it('renders any other markup as text, without elements or attributes', () => {
		const container = render('<img src=x onerror=alert(1)><a href="https://evil.example">link</a><b onclick="alert(1)" style="color:red">bold</b><script>alert(1)</script><iframe src="https://evil.example"></iframe><!-- comment -->')

		expect(container.querySelectorAll('img, a, script, iframe')).toHaveLength(0)
		expect(container.querySelector('b').attributes).toHaveLength(0)
		expect(container.textContent).toBe('linkboldalert(1)')
	})

	it('shows escaped characters as they are', () => {
		const container = render('Group R&amp;D &lt;b&gt;')

		expect(container.textContent).toBe('Group R&D <b>')
		expect(container.querySelectorAll('b')).toHaveLength(0)
	})

	it('accepts a missing message', () => {
		expect(render(undefined).textContent).toBe('')
	})
})
