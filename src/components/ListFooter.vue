<template>
	<div class="list-footer">
		<slot />
	</div>
</template>

<script>
export default {
	name: 'ListFooter',
}
</script>

<style scoped>
.list-footer {
	display: flex;
	justify-content: left;
	align-items: center;
	gap: calc(var(--default-grid-baseline) * 2);
	width: 250px;
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
