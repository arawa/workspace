<?php

namespace OCA\Workspace\Attribute;

use Attribute;

/**
 * The `gid` parameter must be one of the own groups of the workspace given by
 * the `id` parameter: its user group, its manager group or one of its
 * subgroups. A group that does not exist gets the same answer as a group of
 * another workspace.
 */
#[Attribute(Attribute::TARGET_METHOD)]
class RequireGroupInSpace {
}
