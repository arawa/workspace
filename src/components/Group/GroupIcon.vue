<template>
	<NcIconSvgWrapper v-if="added" :svg="isDarkTheme ? AddedGroupWhite : AddedGroupBlack" />
	<NcIconSvgWrapper v-else :path="mdiAccountMultiple" />
</template>

<script>
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import { mdiAccountMultiple } from '@mdi/js'
import AddedGroupBlack from '../../../img/added_group_black.svg?raw'
import AddedGroupWhite from '../../../img/added_group_white.svg?raw'
import { useIsDarkTheme } from '@nextcloud/vue/composables/useIsDarkTheme'

export default {
	name: 'GroupIcon',
	components: {
		NcIconSvgWrapper,
	},
	props: {
		// true for an added group, false for a workspace group
		added: {
			type: Boolean,
			default: false,
		},
	},
	setup() {
		return {
			isDarkTheme: useIsDarkTheme(),
		}
	},
	data() {
		return {
			mdiAccountMultiple,
			AddedGroupBlack,
			AddedGroupWhite,
		}
	},
}
</script>
