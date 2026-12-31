<template>
	<ListFooter>
		<NcLoadingIcon :size="24" />
		<span>{{ message }}</span>
	</ListFooter>
</template>

<script>
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import ListFooter from './ListFooter.vue'

export default {
	name: 'PageLoader',
	components: {
		ListFooter,
		NcLoadingIcon,
	},
	props: {
		message: {
			type: String,
			default: t('workspace', 'Loading\u00A0…'),
		},
	},
}
</script>
