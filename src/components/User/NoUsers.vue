<template>
	<NcEmptyContent class="empty-content"
		:name="t('workspace', 'No users')"
		:description="t('workspace', 'There are no users in this workspace/group yet')">
		<template #icon>
			<NcIconSvgWrapper name="account-off" :path="mdiAccountOff" />
		</template>
	</NcEmptyContent>
</template>

<script>
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import { mdiAccountOff } from '@mdi/js'

export default {
	name: 'NoUsers',
	components: {
		NcEmptyContent,
		NcIconSvgWrapper,
	},
	data() {
		return {
			mdiAccountOff,
		}
	},
}
</script>
