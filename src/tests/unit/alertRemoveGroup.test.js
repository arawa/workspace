import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import AlertRemoveGroup from '../../AlertRemoveGroup.vue'

const warning = (message) => mount(AlertRemoveGroup, { props: { message } }).find('p')

describe('AlertRemoveGroup', () => {
	it('shows the bold parts and the line breaks of the message', () => {
		const paragraph = warning('<b>Warning!</b> Group <b>R&D</b>, except:<br><br>- <b>WM-foo</b>')

		expect(paragraph.text()).toBe('Warning! Group R&D, except:- WM-foo')
		expect(paragraph.findAll('b').map((bold) => bold.text())).toEqual(['Warning!', 'R&D', 'WM-foo'])
		expect(paragraph.findAll('br')).toHaveLength(2)
	})

	it('shows any other tag as text', () => {
		const name = '<img src=x onerror=alert(1)>'

		expect(warning(`Group <b>${name}</b>`).find('img').exists()).toBe(false)
		expect(warning(`Group <b>${name}</b>`).text()).toBe(`Group ${name}`)
	})
})
