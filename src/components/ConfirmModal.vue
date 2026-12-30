<template>
	<NcModal @close="$emit('cancel')">
		<div class="confirm-modal">
			<slot />
			<div class="confirm-modal__buttons">
				<NcButton
					variant="secondary"
					@click="$emit('cancel')">
					{{ t('workspace', 'Cancel') }}
				</NcButton>
				<NcButton
					:variant="confirmVariant"
					:disabled="disabled"
					@click="$emit('confirm')">
					{{ confirmLabel }}
				</NcButton>
			</div>
		</div>
	</NcModal>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcModal from '@nextcloud/vue/components/NcModal'

export default {
	name: 'ConfirmModal',
	components: {
		NcButton,
		NcModal,
	},
	props: {
		confirmLabel: {
			type: String,
			required: true,
		},
		confirmVariant: {
			type: String,
			default: 'primary',
		},
		// true to disable the confirmation button
		disabled: {
			type: Boolean,
			default: false,
		},
	},
	emits: ['cancel', 'confirm'],
}
</script>

<style scoped>
.confirm-modal {
	padding: calc(var(--default-grid-baseline) * 6);
	margin-top: calc(var(--default-grid-baseline) * 5);
}

.confirm-modal__buttons {
	display: flex;
	justify-content: space-between;
	margin-top: calc(var(--default-grid-baseline) * 6);
}
</style>
