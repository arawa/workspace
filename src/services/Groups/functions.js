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

/**
 * Encodes a gid for a {gid} segment of a route: generateUrl() encodes it a second time, so that
 * an encoded "/" gets past Apache (AllowEncodedSlashes Off). The controller decodes it once
 *
 * @param {string} gid the gid of a group
 * @return {string}
 */
export function encodeGid(gid) {
	return encodeURIComponent(gid)
}
