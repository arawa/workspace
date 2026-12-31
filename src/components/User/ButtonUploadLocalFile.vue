<!--
	@copyright Copyright (c) 2017 Arawa

	@author 2024 Baptiste Fotia <baptiste.fotia@arawa.fr>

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
	<div>
		<NcButton :disabled="disabled" @click="uploadNewFile()">
			<template #icon>
				<NcLoadingIcon v-if="loading" :size="20" />
				<Upload v-else :size="20" />
			</template>
			{{ t('workspace', 'Upload new files') }}
		</NcButton>
		<input ref="filesAttachment"
			type="file"
			hidden
			@change="handleUploadFile">
	</div>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import Upload from 'vue-material-design-icons/Upload.vue'

export default {
	name: 'ButtonUploadLocalFile',
	components: {
		NcButton,
		NcLoadingIcon,
		Upload,
	},
	props: {
		disabled: {
			type: Boolean,
			default: false,
		},
		loading: {
			type: Boolean,
			default: false,
		},
	},
	emits: ['import'],
	methods: {
		uploadNewFile() {
			this.$refs.filesAttachment.click()
		},
		handleUploadFile(event) {
			const file = event.target.files[0]
			if (!file) {
				return
			}
			const formData = new FormData()
			formData.append('file', file)
			// Lets the user choose the same file again
			event.target.value = ''
			this.$emit('import', formData)
		},
	},
}
</script>
