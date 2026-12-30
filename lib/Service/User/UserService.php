<?php

/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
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

namespace OCA\Workspace\Service\User;

use OCA\Workspace\Db\GroupFoldersGroupsMapper;
use OCA\Workspace\Service\Group\ConnectedGroupsService;
use OCA\Workspace\Service\Group\ManagersWorkspace;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class UserService {
	public function __construct(
		private IGroupManager $groupManager,
		private IUserSession $userSession,
		private LoggerInterface $logger,
		private ConnectedGroupsService $connectedGroups,
		private IURLGenerator $urlGenerator,
		private UserGroup $userGroup,
		private GroupFoldersGroupsMapper $groupFoldersGroupsMapper,
		private IAppConfig $appConfig,
	) {
	}

	/**
	 *
	 * Given a IUser, returns an array containing all the user information
	 * needed for the frontend
	 *
	 * @deprecated 3.1.0|4.0.0
	 * @uses \OCA\Workspace\Formatter\Import\UserFormatter
	 *
	 * @param IUser $user
	 * @param array $space
	 * @param string $role
	 *
	 * @return array|null
	 *
	 */

	public function formatUser(IUser $user, array $space, string $role): ?array {
		if (is_null($user)) {
			return null;
		}

		// Gets the workspace subgroups the user is member of
		$groups = [];

		if (!isset($space['groups'])) {
			throw new \Exception('The "groups" key is missing');
		}

		if (!is_array($space['groups'])) {
			throw new \Exception('The "groups" key is missing');
		}

		foreach ($this->groupManager->getUserGroups($user) as $group) {
			if (in_array($group->getGID(), array_keys($space['groups']), true) || $this->connectedGroups->isConnectedToWorkspace($group->getGID(), array_keys($space['groups']))) {
				array_push($groups, $group->getGID());
			}
		}

		$isStrictSpaceUser = $this->connectedGroups->isStrictSpaceUser($user->getUID(), UserGroup::get($space['id']));

		return [
			'uid' => $user->getUID(),
			'name' => $user->getDisplayName(),
			'email' => $user->getEmailAddress(),
			'subtitle' => $user->getEmailAddress(),
			'groups' => $groups,
			'role' => $role,
			'is_connected' => !$isStrictSpaceUser,
			'profile' => $this->urlGenerator->linkToRouteAbsolute('profile.ProfilePage.index', ['targetUserId' => $user->getUID()])
		];
	}

	/**
	 * @return boolean true if user is general admin, false otherwise (or without a user session, e.g. in occ)
	 */
	public function isUserGeneralAdmin(): bool {
		$user = $this->userSession->getUser();
		if ($user !== null && $this->groupManager->isInGroup($user->getUID(), ManagersWorkspace::GENERAL_MANAGER)) {
			return true;
		}
		return false;
	}

	/**
	 * @return boolean true if user is a space manager, false otherwise
	 */
	public function isSpaceManager(): bool {
		$user = $this->userSession->getUser();
		if ($this->groupManager->isInGroup($user->getUID(), ManagersWorkspace::WORKSPACES_MANAGERS)) {
			return true;
		}

		return false;
	}

	/**
	 * @return boolean true if user is a member of the user group of the specified workspace, false otherwise
	 */
	public function isMemberOfSpace(int $spaceId): bool {
		$user = $this->userSession->getUser();
		return $user !== null && $this->groupManager->isInGroup($user->getUID(), UserGroup::get($spaceId));
	}

	/**
	 * Whether the current user may create a workspace: a General Manager always,
	 * a Workspace Manager only when `allow_wm_workspace_creation` is enabled.
	 */
	public function canCreateWorkspace(): bool {
		if ($this->isUserGeneralAdmin()) {
			return true;
		}

		$user = $this->userSession->getUser();
		if ($user === null || !$this->groupManager->isInGroup($user->getUID(), ManagersWorkspace::WORKSPACES_MANAGERS)) {
			return false;
		}

		return $this->appConfig->getAppValueBool('allow_wm_workspace_creation', false);
	}

	/**
	 * @param int[] $spaceIds
	 * @return int[] the workspaces whose user group the connected user is in, with a single group lookup
	 */
	public function filterMemberSpaceIds(array $spaceIds): array {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return [];
		}

		$gids = $this->groupManager->getUserGroupIds($user);

		return array_values(array_filter($spaceIds, fn (int $spaceId) => in_array(UserGroup::get($spaceId), $gids, true)));
	}

	public function isSimpleUserOfSpace(array $space): bool {
		if ($this->isUserGeneralAdmin() || $this->isSpaceManagerOfSpace($space)) {
			return false;
		}
		return true;
	}

	/**
	 * @param array $space The space
	 * @return boolean true if user is member of the user group of the specified workspace, false otherwise
	 */
	public function isUserOfSpace(array $space): bool {
		return $this->groupManager->isInGroup($this->userSession->getUser()->getUID(), UserGroup::get($space['id']));
	}

	/**
	 * @param array $id The space id
	 * @return boolean true if user is space manager of the specified workspace, false otherwise
	 */
	public function isSpaceManagerOfSpace(array $space): bool {
		$user = $this->userSession->getUser();
		if ($user !== null && $this->groupManager->isInGroup($user->getUID(), WorkspaceManagerGroup::get($space['id']))) {
			return true;
		}
		return false;
	}

	/**
	 * Whether the user belongs to one of the workspace's groups, added groups
	 * included: a member coming from an added group is promoted to manager
	 * before being added to the workspace's user group.
	 *
	 * @param array $space the workspace as SpaceManager::get() returns it
	 */
	public function isInSpaceGroups(IUser $user, array $space): bool {
		$gids = array_merge(
			array_keys($space['groups'] ?? []),
			array_keys((array)($space['added_groups'] ?? []))
		);

		foreach ($gids as $gid) {
			if ($this->groupManager->isInGroup($user->getUID(), $gid)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Return `true` if the user can be removed from workspace manager group (SPACE-GE), Otherwise, `false`.
	 *
	 * @param IUser $user
	 * @return boolean
	 */
	public function canRemoveWorkspaceManagers(IUser $user): bool {
		$canRemove = false;

		if ($this->appConfig->getAppValueBool('allow_wm_workspace_creation', false)) {
			return false;
		}

		$groups = $this->groupManager->getUserGroups($user);
		$allManagersGroups = array_filter(
			$groups,
			fn ($group) => WorkspaceManagerGroup::isWorkspaceAdminGroupId($group->getGID())
		);

		$canRemove = count($allManagersGroups) === 0 ? true : false;

		if (!$canRemove) {
			$this->logger->debug('User is still manager of other workspaces, will not be removed from ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' group.');
		}

		return $canRemove;
	}

	/**
	 * This function removes a GE from the WorkspaceManagers group when necessary
	 *
	 * @param IUser $user
	 * @return void
	 *
	 * @deprecated
	 *
	 * @uses \OCA\Workspace\Service\Group\AdminUserGroup::removeUser
	 */
	public function removeGEFromWM(IUser $user): void {
		$this->logger->debug('User is not manager of any other workspace, removing it from the ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' group.');
		$workspaceUserGroup = $this->groupManager->get(ManagersWorkspace::WORKSPACES_MANAGERS);
		if ($workspaceUserGroup !== null) {
			$workspaceUserGroup->removeUser($user);
		}

		return;
	}
}
