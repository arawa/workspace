<template>
	<NcAppNavigationItem
		:to="{ name: 'space.group.show', params: { space: spaceId, slug: group.slug } }"
		:name="group.displayName">
		<template #icon>
			<GroupIcon :added="addedGroup" />
		</template>
		<template #counter>
			<NcCounterBubble :count="count" class="user-counter" />
		</template>
	</NcAppNavigationItem>
</template>

<script>
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcCounterBubble from '@nextcloud/vue/components/NcCounterBubble'
import GroupIcon from '../Group/GroupIcon.vue'

export default {
	name: 'GroupMenuItem',
	components: {
		GroupIcon,
		NcAppNavigationItem,
		NcCounterBubble,
	},
	props: {
		group: {
			type: Object,
			required: true,
		},
		spaceName: {
			type: String,
			required: true,
		},
		spaceId: {
			type: Number,
			required: true,
		},
		addedGroup: {
			type: Boolean,
			required: false,
			default: false,
		},
		count: {
			type: Number,
			required: true,
			default: 0,
		},
	},
}
</script>
