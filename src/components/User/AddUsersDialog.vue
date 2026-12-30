<template>
	<NcDialog :name="t('workspace', 'Add users')"
		size="normal"
		:open="true"
		@update:open="$emit('close')">
		<AddUsersTabs @close-sidebar="$emit('close')" />
	</NcDialog>
</template>

<script>
import NcDialog from '@nextcloud/vue/components/NcDialog'
import AddUsersTabs from './AddUsersTabs.vue'

export default {
	name: 'AddUsersDialog',
	components: {
		AddUsersTabs,
		NcDialog,
	},
	emits: ['close'],
}
</script>
