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
 */

/**
 * Messages embed values that users control (user ids from a CSV file, group
 * or workspace names...), so they are never rendered as HTML. Only their line
 * breaks and bold text are kept, any other markup is shown as text.
 */

/**
 * Allowed tags. To allow a new tag, add it here.
 */
const ALLOWED_TAGS = new Set([
	'br',
	'b',
])

/**
 * DOMParser builds an inert document: nothing is run or loaded while parsing.
 *
 * @param {string} message message that may hold <br> and <b> tags
 * @return {DocumentFragment}
 */
export function toSafeNodes(message) {
	const parsed = new DOMParser().parseFromString(String(message ?? ''), 'text/html')
	return copyChildren(parsed.body)
}

/**
 * @param {Node} source parsed node
 * @return {DocumentFragment}
 */
function copyChildren(source) {
	const fragment = document.createDocumentFragment()
	source.childNodes.forEach(child => fragment.append(copyNode(child)))
	return fragment
}

/**
 * @param {Node} node parsed node
 * @return {Node|string} the copy, or its text
 */
function copyNode(node) {
	if (node.nodeType === Node.TEXT_NODE) {
		return node.textContent
	}
	if (node.nodeType === Node.ELEMENT_NODE) {
		return copyElement(node)
	}
	return ''
}

/**
 * An allowed element is created anew, so none of its attributes is kept.
 * Any other element is replaced by its content.
 *
 * @param {Element} element parsed element
 * @return {Node}
 */
function copyElement(element) {
	const tag = element.nodeName.toLowerCase()
	if (!ALLOWED_TAGS.has(tag)) {
		return copyChildren(element)
	}
	const copy = document.createElement(tag)
	copy.append(copyChildren(element))
	return copy
}
