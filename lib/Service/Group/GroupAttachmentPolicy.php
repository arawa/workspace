<?php

/**
 * @copyright Copyright (c) 2026 Arawa
 *
 * @author 2026 Baptiste Fotia <fotia.baptiste@hotmail.com>
 *
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\Workspace\Service\Group;

use OCA\Workspace\Db\GroupFoldersGroupsMapper;
use OCP\IGroup;

/**
 * Decides which groups may be attached to a workspace, or filled through it.
 */
class GroupAttachmentPolicy {
	/**
	 * Groups that must never be attached to a workspace nor filled through it.
	 */
	public const PRIVILEGED_GIDS = [
		'admin',
		ManagersWorkspace::GENERAL_MANAGER,
		ManagersWorkspace::WORKSPACES_MANAGERS,
	];

	public function __construct(
		private GroupFoldersGroupsMapper $groupFoldersGroupsMapper,
	) {
	}

	public function isPrivileged(string $gid): bool {
		return in_array($gid, self::PRIVILEGED_GIDS, true);
	}

	/**
	 * Whether the group may be attached to a workspace.
	 *
	 * A workspace group that is not attached yet is the normal case: the
	 * frontend creates a subgroup, then attaches it. One that is already
	 * attached belongs to a workspace and must not be borrowed by another.
	 *
	 * Database errors are not caught here: the caller decides how to refuse.
	 */
	public function canBeAttached(IGroup $group): bool {
		$gid = $group->getGID();

		if ($this->isPrivileged($gid)) {
			return false;
		}

		if (GroupsWorkspace::isWorkspaceGroup($group)) {
			return !$this->groupFoldersGroupsMapper->isGroupAppliedToAGroupfolder($gid);
		}

		return true;
	}
}
