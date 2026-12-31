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
		<NcButton :disabled="disabled" @click="shareCsvFromFiles()">
			<template #icon>
				<NcLoadingIcon v-if="loading" :size="20" />
				<Folder v-else :size="20" />
			</template>
			{{ t('workspace', 'Choose from Files') }}
		</NcButton>
	</div>
</template>

<script>
import { getFilePickerBuilder } from '@nextcloud/dialogs'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import Folder from 'vue-material-design-icons/Folder.vue'

const picker = getFilePickerBuilder(t('deck', 'File to share'))
	.setMultiSelect(false)
	.setType(1)
	.allowDirectories()
	.build()

export default {
	name: 'ButtonUploadShareFiles',
	components: {
		NcButton,
		NcLoadingIcon,
		Folder,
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
		shareCsvFromFiles() {
			picker.pick()
				.then((path) => {
					const formData = new FormData()
					formData.append('path', path)
					this.$emit('import', formData)
				})
		},
	},
}

</script>
