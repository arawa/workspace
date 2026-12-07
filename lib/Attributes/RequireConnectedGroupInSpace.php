<?php

namespace OCA\Workspace\Attribute;

use Attribute;

/**
 * The `gid` parameter must be one of the Nextcloud groups attached to the
 * workspace given by the `spaceId` parameter. A group that does not exist
 * gets the same answer as a group that is not attached to it.
 */
#[Attribute(Attribute::TARGET_METHOD)]
class RequireConnectedGroupInSpace {
}
