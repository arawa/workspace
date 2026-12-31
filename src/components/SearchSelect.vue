<template>
	<NcSelect class="search-select"
		:appendToBody="false">
		<template #no-options>
			<span />
		</template>
		<template #option="option">
			<div class="option-content">
				<slot name="option" v-bind="option" />
			</div>
		</template>
	</NcSelect>
</template>

<script>
import NcSelect from '@nextcloud/vue/components/NcSelect'

export default {
	name: 'SearchSelect',
	components: {
		NcSelect,
	},
}
</script>

<style scoped>
.search-select.v-select.select.vs--open :deep(.vs__dropdown-menu) {
	border-width: 2px !important;
	border-color: var(--color-border-dark) !important;
}

.search-select.v-select.select.vs--open:hover :deep(.vs__dropdown-menu) {
	border-color: var(--color-primary) !important;
}

.option-content {
	display: flex;
	align-items: center;
	justify-content: start;
	gap: calc(var(--default-grid-baseline) * 3);
	cursor: pointer;
}
</style>
