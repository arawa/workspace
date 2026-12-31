import { describe, expect, it } from 'vitest'
import { ref } from 'vue'
import { mount } from '@vue/test-utils'
import { mdiAccountMultiple } from '@mdi/js'
import { useIsDarkTheme } from '@nextcloud/vue/composables/useIsDarkTheme'
import GroupIcon from '../../components/Group/GroupIcon.vue'
import AddedGroupBlack from '../../../img/added_group_black.svg?raw'
import AddedGroupWhite from '../../../img/added_group_white.svg?raw'

const mountIcon = (isDark, props) => {
	useIsDarkTheme.mockReturnValue(ref(isDark))
	return mount(GroupIcon, { props })
}

describe('GroupIcon', () => {
	it('shows the workspace group icon by default', () => {
		expect(mountIcon(false).attributes('path')).toBe(mdiAccountMultiple)
	})

	it('follows the theme for an added group', () => {
		expect(mountIcon(false, { added: true }).attributes('svg')).toBe(AddedGroupBlack)
		expect(mountIcon(true, { added: true }).attributes('svg')).toBe(AddedGroupWhite)
	})

	it('passes the other attributes to the icon', () => {
		expect(mountIcon(false, { added: true, size: 16 }).attributes('size')).toBe('16')
	})
})
