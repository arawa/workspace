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

namespace OCA\Workspace\Service\Workspace;

use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCA\Workspace\Service\Share\GroupMembersOnlyChecker;
use OCA\Workspace\Service\Share\ShareMembersOnlyFilter;
use OCA\Workspace\Service\User\UserService;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Share\IManager;
use OCP\Share\IShare;
use Psr\Log\LoggerInterface;

class WorkspaceService {
	public function __construct(
		private IGroupManager $groupManager,
		private IManager $shareManager,
		private IUserManager $userManager,
		private IUserSession $userSession,
		private LoggerInterface $logger,
		private SpaceMapper $spaceMapper,
		private UserService $userService,
		private ShareMembersOnlyFilter $shareMembersFilter,
		private GroupMembersOnlyChecker $memberGroupOnlyChecker,
		private ISearch $collaboratorSearch,
	) {
	}

	/**
	 * @param string $term
	 * @return IUser[]
	 * @deprecated since 3.0.1
	 * @uses \OCA\Workspace\Service\User\UserSearcher
	 */
	private function searchUsersByMailing(string $term): array {
		[$usersByEmailSearched, $hasMoreResults] = $this->collaboratorSearch->search(
			$term,
			[
				IShare::TYPE_EMAIL
			],
			false,
			30,
			0
		);

		$usersFound = $usersByEmailSearched['users'] ?? [];
		$exactUsersFound = $usersByEmailSearched['exact']['users'] ?? [];

		$users = array_merge($exactUsersFound, $usersFound);

		// userManager->get() returns null for a result without a local account (e.g. unmapped LDAP)
		return array_filter(array_map(
			fn ($user) => $this->userManager->get($user['uuid']),
			$users
		));
	}

	/**
	 * @param string $term
	 * @return IUser[]
	 * @deprecated since 3.0.1
	 * @uses \OCA\Workspace\Service\User\UserSearcher
	 */
	private function searchUsersByDisplayName(string $term): array {
		$term = $term === '*' ? '' : $term;

		// The sharing search applies the user enumeration settings of the instance,
		// which IUserManager::searchDisplayName() ignores.
		[$result] = $this->collaboratorSearch->search(
			$term,
			[
				IShare::TYPE_USER
			],
			false,
			50,
			0
		);

		$uids = array_map(
			fn (array $match): string => (string)$match['value']['shareWith'],
			array_merge($result['exact']['users'] ?? [], $result['users'] ?? [])
		);

		// The sharing search never returns the current user, who may still add themselves to a workspace.
		$currentUser = $this->userSession->getUser();
		if ($currentUser !== null && $this->userMatchesTerm($currentUser, $term)) {
			$uids[] = $currentUser->getUID();
		}

		$users = array_map(
			fn (string $uid) => $this->userManager->get($uid),
			array_unique($uids)
		);

		return array_values(array_filter($users));
	}

	private function userMatchesTerm(IUser $user, string $term): bool {
		$term = mb_strtolower($term);

		return str_contains(mb_strtolower($user->getUID()), $term)
			|| str_contains(mb_strtolower($user->getDisplayName()), $term);
	}

	/**
	 * @param string $term
	 * @return IUser[]
	 * @deprecated since 3.0.1
	 * @uses \OCA\Workspace\Service\User\UserSearcher
	 */
	public function searchUsers(string $term): array {
		$users = [];
		$REGEX_FULL_MAIL = '/^(?:[a-zA-Z0-9_.+\-]+@|@[a-zA-Z0-9_.+\-]+|[a-zA-Z0-9_.+\-]+@[a-zA-Z0-9_.+\-]+(?:\.[a-zA-Z0-9_.*\-]+)*)$/';

		if (preg_match($REGEX_FULL_MAIL, $term) === 1) {
			$users = $this->searchUsersByMailing($term);
		} else {
			$users = $this->searchUsersByDisplayName($term);
		}

		/**
		 * Change OC\User\LazyUser to OC\User\User.
		 */
		$users = array_map(fn ($user) => $this->userManager->get($user->getUID()), $users);

		return $users;
	}

	/**
	 * Returns a list of users whose name matches $term
	 *
	 * @param string $term
	 * @param array $space the workspace, as loaded on the server
	 *
	 * @return array
	 */
	public function autoComplete(string $term, array $space): array {
		// lookup users
		$searchingUsers = $this->searchUsers($term);

		$users = [];
		foreach ($searchingUsers as $user) {
			if ($user->isEnabled()) {
				$users[] = $user;
			}
		}

		if ($this->memberGroupOnlyChecker->checkboxIsChecked()) {
			$users = $this->shareMembersFilter->filterUsersGroupOnly($users);
		}

		if ($this->memberGroupOnlyChecker->groupsExcludeSelected()) {
			if ($this->memberGroupOnlyChecker->checkMemberInGroupExcluded()) {
				$users = $this->shareMembersFilter->excludeGroupsList($users);
			}
		}

		// transform in a format suitable for the app
		$data = [];
		foreach ($users as $user) {
			$role = 'user';
			if ($this->groupManager->isInGroup(
				$user->getUID(),
				WorkspaceManagerGroup::get($space['id']))
			) {
				$role = 'wm';
			}
			$currentUser = $this->userService->formatUser($user, $space, $role);

			$data[] = $currentUser;
		}

		return $data;
	}

	public function getAll(?int $page = null, ?int $limit = null, ?string $name = null, ?string $uid = null, ?array $ids = null): array {
		$spaces = $this->spaceMapper->findAll($page, $limit, $name, $uid, $ids);

		$newSpaces = [];
		foreach ($spaces as $space) {
			$newSpace = $space->jsonSerialize();
			$newSpaces[] = $newSpace;
		}
		return $newSpaces;
	}

	/**
	 * Adds users information to a workspace
	 */
	public function addUsersInfo(string|array $workspace): \stdClass {
		// Caution: It is important to add users from the workspace's user group before adding the users
		// from the workspace's manager group, as users may be members of both groups
		$this->logger->debug('Adding users information to workspace');
		$users = [];
		$group = $this->groupManager->get(UserGroup::get($workspace['id']));
		// TODO Handle is_null($group) better (remove workspace from list?)
		if (!is_null($group)) {
			foreach ($group->getUsers() as $user) {
				$users[$user->getUID()] = $this->userService->formatUser($user, $workspace, 'user');
			};
		}
		// TODO Handle is_null($group) better (remove workspace from list?)
		$group = $this->groupManager->get(WorkspaceManagerGroup::get($workspace['id']));
		if (!is_null($group)) {
			foreach ($group->getUsers() as $user) {
				if (isset($users[$user->getUID()])) {
					$users[$user->getUID()] = $this->userService->formatUser($user, $workspace, 'wm');
				}
			};
		}

		return (object)$users;
	}
}
