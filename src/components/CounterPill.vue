<!--
  - SPDX-FileCopyrightText: 2026 Arawa
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<!-- NcCounterBubble has no slot for an icon: this pill reuses its base colors and sizes only,
	not its active/outlined variants -->
<template>
	<span class="counter-pill"
		:class="{ 'counter-pill--highlighted': highlighted }"
		role="img"
		:title="label"
		:aria-label="label">
		<NcIconSvgWrapper :path="path" :svg="svg" :size="16" />
		<span class="counter-pill__count">{{ compactCount }}</span>
	</span>
</template>

<script>
import { getCanonicalLocale } from '@nextcloud/l10n'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'

// Same humanization as NcCounterBubble (1500 -> 1.5K); built once, not per pill.
const compactFormat = new Intl.NumberFormat(getCanonicalLocale(), { notation: 'compact' })

export default {
	name: 'CounterPill',
	components: {
		NcIconSvgWrapper,
	},
	props: {
		count: {
			type: Number,
			required: true,
		},
		// One of path (mdi icon) or svg (raw markup) is expected
		path: {
			type: String,
			default: '',
		},
		svg: {
			type: String,
			default: '',
		},
		// Says what is counted, e.g. "5 users": the icon alone is hidden from screen readers
		label: {
			type: String,
			required: true,
		},
		highlighted: {
			type: Boolean,
			default: false,
		},
	},
	computed: {
		compactCount() {
			return compactFormat.format(this.count)
		},
	},
}
</script>

<style scoped>
.counter-pill {
	display: flex;
	align-items: center;
	gap: 2px;
	height: 22px;
	padding: 0 calc(1.5 * var(--default-grid-baseline));
	border-radius: 11px;
	background-color: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
	font-size: var(--font-size-small, 13px);
	font-weight: bold;
}

.counter-pill--highlighted {
	background-color: var(--color-primary-element);
	color: var(--color-primary-element-text);
}
</style>

<!-- Not scoped: the active class sits on the parent navigation entry -->
<style>
/* Before NC 34 the active entry is solid primary: invert the pill, as NcCounterBubble does */
.app-navigation-entry--legacy.active .counter-pill--highlighted {
	background-color: var(--color-main-background);
	color: var(--color-primary-element);
}
</style>
