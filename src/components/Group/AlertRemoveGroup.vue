<template>
	<ConfirmModal
		labelId="alert-remove-group-message"
		:confirmLabel="t('workspace', 'Confirm')"
		@cancel="$emit('cancel')"
		@confirm="$emit('remove-group')">
		<NcNoteCard id="alert-remove-group-message" type="warning">
			<p v-html="message" />
		</NcNoteCard>
	</ConfirmModal>
</template>

<script>
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import ConfirmModal from '../ConfirmModal.vue'

export default {
	name: 'AlertRemoveGroup',
	components: {
		ConfirmModal,
		NcNoteCard,
	},
	props: {
		message: {
			type: String,
			required: true,
		},
	},
	emits: ['cancel', 'remove-group'],
}
</script>
