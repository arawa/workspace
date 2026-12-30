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

use OCA\Workspace\Service\Workspace\SpaceManager;

/**
 * Tells which groups of a workspace a Workspace Manager may act on.
 *
 * A workspace's own groups are its user group (SPACE-U-<id>), its manager
 * group (SPACE-GE-<id>) and its subgroups (SPACE-G-<name>-<id>). Added groups,
 * which are Nextcloud groups attached to the workspace, are never among them.
 *
 * Every decision relies on the gid, which nobody can change. The display name
 * only serves to recognise the subgroups created before 3.0. No privileged
 * group (admin, GeneralManager, WorkspacesManagers) can match these gids.
 */
class WorkspaceGroupPolicy {
	public function __construct(
		private SpaceManager $spaceManager,
	) {
	}

	/**
	 * The gids of the workspace's user group, manager group and subgroups,
	 * among the groups attached to it.
	 *
	 * @return list<string>
	 */
	public function ownGroupIds(int $spaceId): array {
		$space = $this->spaceManager->get($spaceId);

		if (is_null($space)) {
			return [];
		}

		return self::ownGids($space);
	}

	/**
	 * Same as ownGroupIds(), for a workspace already loaded.
	 *
	 * Its `groups` key is not enough: a Nextcloud group whose display name
	 * starts with G- lands there too.
	 *
	 * @param array $space The workspace as SpaceManager::get() returns it
	 * @return list<string>
	 */
	public static function ownGids(array $space): array {
		$gids = [];
		foreach ($space['groups'] as $gid => $group) {
			if (self::isOwnGid((int)$space['id'], (string)$gid, $group['displayName'] ?? '')) {
				$gids[] = (string)$gid;
			}
		}

		return $gids;
	}

	/**
	 * Whether a group attached to the workspace is one of its own groups,
	 * judging by its gid alone, and by its display name for a subgroup
	 * created before 3.0.
	 */
	public static function isOwnGid(int $spaceId, string $gid, string $displayName): bool {
		return $gid === UserGroup::get($spaceId)
			|| $gid === WorkspaceManagerGroup::get($spaceId)
			|| self::isSubgroupId($spaceId, $gid, $displayName);
	}

	/**
	 * Whether the group is the workspace's user group, its manager group,
	 * or one of its subgroups.
	 */
	public function isOwnGroup(int $spaceId, string $gid): bool {
		return in_array($gid, $this->ownGroupIds($spaceId), true);
	}

	/**
	 * Whether the group is one of the workspace's subgroups: one of its own
	 * groups, other than its user group and its manager group.
	 */
	public function isSubgroup(int $spaceId, string $gid): bool {
		return $gid !== UserGroup::get($spaceId)
			&& $gid !== WorkspaceManagerGroup::get($spaceId)
			&& $this->isOwnGroup($spaceId, $gid);
	}

	/**
	 * Whether the group is one of the Nextcloud groups attached to the
	 * workspace, never one of its own groups.
	 */
	public function isConnectedGroup(int $spaceId, string $gid): bool {
		return in_array($gid, $this->spaceManager->findAddedGroupIds($spaceId), true);
	}

	/**
	 * Whether another group of the workspace already has this display name,
	 * whatever its case: the rule the frontend applies too.
	 */
	public function isNameTaken(int $spaceId, string $displayName, ?string $exceptGid = null): bool {
		$groups = $this->spaceManager->get($spaceId)['groups'] ?? [];

		foreach ($groups as $gid => $group) {
			if ((string)$gid !== $exceptGid
				&& mb_strtolower($group['displayName'] ?? '') === mb_strtolower($displayName)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A subgroup's gid ends with the workspace id: SPACE-G-<name>-<id> since
	 * 3.0, <name>-<id> before, the latter recognised by its G- display name.
	 */
	private static function isSubgroupId(int $spaceId, string $gid, string $displayName): bool {
		if (!str_ends_with($gid, '-' . $spaceId)) {
			return false;
		}

		if (GroupsWorkspace::isWorkspaceSubGroup($gid)) {
			return true;
		}

		return !str_starts_with($gid, 'SPACE-')
			&& str_starts_with($displayName, GroupsWorkspace::LEGACY_DISPLAY_PREFIX_LOCAL_GROUP);
	}
}
