<!--
	@copyright Copyright (c) 2017 Arawa

	@author 2023 Baptiste Fotia <baptiste.fotia@arawa.fr>
	@author 2023 Andrei Zheksi <andrei.zheksi@arawa.fr>

	@license GNU AGPL version 3 or any later version

	This program is free software: you can redistribute it and/or modify
	it under the terms of the GNU Affero General Public License as
	published by the Free Software Foundation, either version 3 of the
	License, or (at your option) any later version.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU Affero General Public License for more details.

	You should have received a copy of the GNU Affero General Public License
	along with this program.  If not, see <http://www.gnu.org/licenses/>.
-->
<template>
	<ConfirmModal class="remove-modal"
		labelId="remove-space-title"
		size="small"
		:confirmLabel="t('workspace', 'Delete workspace')"
		confirmVariant="error"
		:disabled="deleting"
		@cancel="$emit('close')"
		@confirm="$emit('handle-delete')">
		<h2 id="remove-space-title">
			{{ t('workspace', 'Are you sure you want to delete the {space} workspace?', { space: spaceName }, null, { escape: false }) }}
		</h2>
	</ConfirmModal>
</template>

<script>
import ConfirmModal from '../ConfirmModal.vue'

export default {
	name: 'RemoveSpace',
	components: {
		ConfirmModal,
	},
	props: {
		spaceName: { type: String, default: '' },
		deleting: { type: Boolean, default: false },
	},
	emits: ['close', 'handle-delete'],
}
</script>
<style scoped>
.remove-modal :deep(.modal-wrapper .modal-container .confirm-modal) {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	width: 600px;
	height: 100%;
	padding: 0;
	margin-top: 0;
}

.remove-modal :deep(.modal-wrapper .modal-container) {
	height: 200px;
	min-width: 600px;
}

.remove-modal :deep(.modal-wrapper .modal-container .confirm-modal h2) {
	font-weight: bold;
	font-size: 16px;
	text-align: center;
}

.remove-modal {
	min-height: 8rem;
}

.remove-modal :deep(.confirm-modal__buttons) {
	gap: 2rem;
}

</style>
