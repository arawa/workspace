<?php

/**
 * @copyright Copyright (c) 2026 Arawa
 *
 * @author 2026 Baptiste Fotia <baptiste.fotia@arawa.fr>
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

use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroup;
use OCP\Share\IShare;

/**
 * Tells whether the current user may connect an existing group to a workspace.
 *
 * The rule is the one of the group picker: a group the user could share with,
 * which the sharing search decides from the instance's sharing settings, and
 * which is neither a workspace group nor one of the app's role groups.
 */
class ConnectableGroupChecker {
	private const SEARCH_LIMIT = 30;

	public function __construct(
		private ISearch $collaboratorSearch,
	) {
	}

	public function canBeConnected(IGroup $group): bool {
		$gid = $group->getGID();

		if (UserGroup::isWorkspaceGroup($group)
			|| $gid === ManagersWorkspace::GENERAL_MANAGER
			|| $gid === ManagersWorkspace::WORKSPACES_MANAGERS) {
			return false;
		}

		[$result] = $this->collaboratorSearch->search(
			$gid,
			[
				IShare::TYPE_GROUP
			],
			false,
			self::SEARCH_LIMIT,
			0
		);

		foreach ($result['exact']['groups'] ?? [] as $match) {
			if ((string)$match['value']['shareWith'] === $gid) {
				return true;
			}
		}

		return false;
	}
}
