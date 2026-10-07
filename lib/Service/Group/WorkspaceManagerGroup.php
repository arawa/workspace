<?php

/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2023 Baptiste Fotia <baptiste.fotia@arawa.fr>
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

use OCA\Workspace\Db\Space;
use OCA\Workspace\Exceptions\CreateGroupException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;

class WorkspaceManagerGroup extends GroupsWorkspace {
	private IGroupManager $groupManager;

	public function __construct(IGroupManager $groupManager, IAppConfig $appConfig) {
		parent::__construct($appConfig);
		$this->groupManager = $groupManager;
	}

	public static function get(int $spaceId): string {
		return self::PREFIX_GID_MANAGERS . $spaceId;
	}

	public static function getPrefix(): string {
		return self::PREFIX_GID_MANAGERS;
	}

	public function create(Space $space): IGroup {
		$gid = self::PREFIX_GID_MANAGERS . $space->getId();

		// createGroup() returns an existing group as it is: adopting it would
		// make its members managers of the new workspace.
		if ($this->groupManager->groupExists($gid)) {
			throw new CreateGroupException("The group {$gid} already exists.", Http::STATUS_CONFLICT);
		}

		$group = $this->groupManager->createGroup($gid);

		if (is_null($group)) {
			throw new CreateGroupException('Error to create a Space Manager group.', Http::STATUS_CONFLICT);
		}

		$group->setDisplayName(self::getDisplayPrefixManagerGroup() . $space->getSpaceName());

		return $group;
	}
}
