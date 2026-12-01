/**
 * Checks if a group with the same displayName already exists in the space
 *
 * @param {object} space Space object
 * @param {string} displayName name of the group to check
 * @return {undefined|object}
 */
export function alreadyExistsGroupName(space, displayName) {
	// check if a group with the same displayName already exists in the space
	return Object.values(space.groups).find(group => group.displayName.toLowerCase() === displayName.toLowerCase())
}
