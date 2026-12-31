/**
 * Keeps the users who can still be added: neither present in the group (or in the
 * workspace, when there is no group), nor already selected
 *
 * @param {Array<object>} users the users found by a search or an import
 * @param {object} context where the users are to be added
 * @param {object} context.space the workspace
 * @param {string|undefined} context.gid the GID of the group, if any
 * @param {Array<object>} context.selectedUsers the users already selected
 * @return {Array<object>}
 */
export function getUsersToAdd(users, { space, gid, selectedUsers }) {
	const isPresent = (user) => gid === undefined ? user.uid in space.users : user.groups.includes(gid)
	const isSelected = (user) => selectedUsers.some(({ uid }) => uid === user.uid)

	return users.filter((user) => !isPresent(user) && !isSelected(user))
}
