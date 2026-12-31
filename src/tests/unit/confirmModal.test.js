import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ConfirmModal from '../../components/ConfirmModal.vue'

describe('ConfirmModal', () => {
	let wrapper
	// The mocks render every Nextcloud component as a <div>
	const button = (index) => wrapper.findAll('.confirm-modal__buttons > *')[index]
	const onCancel = vi.fn()
	const onConfirm = vi.fn()

	beforeEach(() => {
		vi.clearAllMocks()
		wrapper = mount(ConfirmModal, {
			props: { confirmLabel: 'Delete', onCancel, onConfirm },
		})
	})

	it('cancels with the Cancel button and when the modal is closed', async () => {
		await button(0).trigger('click')
		expect(onCancel).toHaveBeenCalledTimes(1)

		await wrapper.trigger('close')
		expect(onCancel).toHaveBeenCalledTimes(2)
		expect(onConfirm).not.toHaveBeenCalled()
	})

	it('confirms with the confirmation button', async () => {
		await button(1).trigger('click')
		expect(onConfirm).toHaveBeenCalledTimes(1)
		expect(onCancel).not.toHaveBeenCalled()
	})
})
