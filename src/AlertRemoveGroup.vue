<template>
	<NcModal
		labelId="alert-remove-group-message"
		size="normal">
		<div class="container-modal-remove">
			<NcNoteCard id="alert-remove-group-message" type="warning">
				<p>
					<template v-for="(parts, line) in lines" :key="line">
						<br v-if="line > 0">
						<template v-for="(part, index) in parts" :key="index">
							<b v-if="index % 2">{{ part }}</b>
							<span v-else>{{ part }}</span>
						</template>
					</template>
				</p>
			</NcNoteCard>
			<div class="container-buttons-remove">
				<NcButton
					variant="secondary"
					@click="cancel()">
					{{ t('workspace', 'Cancel') }}
				</NcButton>
				<NcButton
					variant="primary"
					@click="removeGroup()">
					{{ t('workspace', 'Confirm') }}
				</NcButton>
			</div>
		</div>
	</NcModal>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcModal from '@nextcloud/vue/components/NcModal'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'

export default {
	name: 'AlertRemoveGroup',
	components: {
		NcButton,
		NcNoteCard,
		NcModal,
	},
	props: {
		// Unescaped text, whose only tags are <b> and <br>
		message: {
			type: String,
			required: true,
		},
	},
	emits: ['cancel', 'remove-group'],
	computed: {
		// The parts of each line: those at an odd index were between <b> and </b>
		lines() {
			return this.message.split('<br>').map((line) => line.split(/<\/?b>/))
		},
	},
	methods: {
		cancel() {
			this.$emit('cancel')
		},
		removeGroup() {
			this.$emit('remove-group')
		},
	},
}
</script>

<style scoped>
.container-buttons-remove {
	display: flex;
	justify-content: space-between;
	margin-top: calc(var(--default-grid-baseline) * 6);
}

.container-modal-remove {
	padding: calc(var(--default-grid-baseline) * 6);
	margin-top: calc(var(--default-grid-baseline) * 5);
}

</style>
