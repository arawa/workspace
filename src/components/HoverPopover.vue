<template>
	<NcPopover placement="right"
		:triggers="['hover']">
		<template #trigger="{ attrs }">
			<slot :attrs="attrs" />
		</template>
		<template #default>
			<div class="popover-content">
				{{ text }}
			</div>
		</template>
	</NcPopover>
</template>

<script>
import NcPopover from '@nextcloud/vue/components/NcPopover'

export default {
	name: 'HoverPopover',
	components: {
		NcPopover,
	},
	props: {
		text: {
			type: String,
			required: true,
		},
	},
}
</script>
