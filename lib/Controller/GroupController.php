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

namespace OCA\Workspace\Controller;

use OCA\Workspace\Exceptions\GroupException;
use OCA\Workspace\Group\Admin\AdminUserGroup;
use OCA\Workspace\Group\SubGroups\SubGroup;
use OCA\Workspace\Service\Group\GroupFolder\GroupFolderManage;
use OCA\Workspace\Service\Group\GroupFormatter;
use OCA\Workspace\Service\Group\GroupsWorkspaceService;
use OCA\Workspace\Service\Group\ManagersWorkspace;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\Group\WorkspaceGroupPolicy;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCA\Workspace\Service\User\UserFormatter;
use OCA\Workspace\Service\User\UserWorkspace;
use OCA\Workspace\Service\UserService;
use OCA\Workspace\Share\Group\GroupMembersOnlyChecker;
use OCA\Workspace\Share\Group\ShareMembersOnlyFilter;
use OCA\Workspace\Space\SpaceManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Collaboration\Collaborators\ISearch;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\Share\IShare;
use Psr\Log\LoggerInterface;

class GroupController extends Controller {
	public function __construct(
		private GroupsWorkspaceService $groupsWorkspace,
		private IGroupManager $groupManager,
		private SpaceManager $spaceManager,
		private IUserManager $userManager,
		private ISearch $collaboratorSearch,
		private LoggerInterface $logger,
		private UserFormatter $userFormatter,
		private UserService $userService,
		private UserWorkspace $userWorkspace,
		private GroupMembersOnlyChecker $groupMembersOnlyChecker,
		private ShareMembersOnlyFilter $shareMembersOnlyFilter,
		private AdminUserGroup $adminUserGroup,
		private WorkspaceGroupPolicy $workspaceGroupPolicy,
	) {
	}

	/**
	 * @SpaceAdminRequired
	 *
	 * Creates a subgroup of the workspace, attached to its groupfolder.
	 * The group's id is generated here: the client only chooses its name.
	 *
	 * @param int $spaceId
	 * @param string $name The subgroup's name, without the workspace's prefix and suffix
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/group')]
	public function create(int $spaceId, string $name): JSONResponse {
		$name = trim($name);
		if ($name === '') {
			return new JSONResponse(['The name of the group cannot be empty'], Http::STATUS_BAD_REQUEST);
		}

		$space = $this->spaceManager->get($spaceId);
		if ($this->workspaceGroupPolicy->isNameTaken($spaceId, SubGroup::getDisplayName($name, $space['name']))) {
			return new JSONResponse(['This group already exists. Please, use another name'], Http::STATUS_CONFLICT);
		}

		try {
			$NCGroup = $this->spaceManager->createSubgroup($spaceId, $name);
		} catch (GroupException $e) {
			return new JSONResponse([$e->getMessage()], $e->getCode());
		}

		return new JSONResponse([
			'group' => GroupFormatter::formatNewGroup($NCGroup),
		]);
	}

	/**
	 * @SpaceAdminRequired
	 *
	 * Deletes a group
	 * Cannot delete GE- and U- groups (This is on-purpose)
	 *
	 * @var string $gid
	 * @var int $spaceId
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/api/group/{gid}')]
	public function delete(string $gid, int $spaceId): JSONResponse {
		$gid = urldecode(urldecode($gid));

		// Never the user group (U-) nor the manager group (WM-), which the
		// workspace cannot live without.
		if (!$this->workspaceGroupPolicy->isSubgroup($spaceId, $gid)) {
			$this->logger->warning("Refused to delete the {$gid} group, which is not a subgroup of the workspace {$spaceId}.");
			return new JSONResponse(['You can only delete a subgroup of this workspace'], Http::STATUS_FORBIDDEN);
		}

		// Delete group
		$NCGroup = $this->groupManager->get($gid);
		if (is_null($NCGroup)) {
			return new JSONResponse(['Group ' . $gid . ' does not exist'], Http::STATUS_EXPECTATION_FAILED);
		}
		$NCGroup->delete();

		return new JSONResponse([
			'gid' => $gid,
			'state' => 'deleted',
			'spaceId' => $spaceId,
			'status' => Http::STATUS_OK
		]);
	}

	/**
	 * @SpaceAdminRequired
	 *
	 * Renames a group
	 * Cannot rename GE- and U- groups (This is on-purpose)
	 *
	 * @var string $gid ID of the group to be renamed
	 * @var string $newGroupName The group's new name
	 * @var int $spaceId
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/api/group/{gid}')]
	public function rename(string $newGroupName,
		string $gid,
		int $spaceId): JSONResponse {
		// The user group (U-) and the manager group (WM-) follow the workspace's
		// name, and are renamed along with it.
		if (!$this->workspaceGroupPolicy->isSubgroup($spaceId, $gid)) {
			$this->logger->warning("Refused to rename the {$gid} group, which is not a subgroup of the workspace {$spaceId}.");
			return new JSONResponse(['You can only rename a subgroup of this workspace'], Http::STATUS_FORBIDDEN);
		}

		// Like every subgroup: it can then never pass for the user group or the
		// manager group, and a subgroup created before 3.0 is still recognised.
		if (!str_starts_with($newGroupName, SubGroup::PREFIX_DISPLAY_NAME)) {
			return new JSONResponse(['The name of a subgroup must start with ' . SubGroup::PREFIX_DISPLAY_NAME], Http::STATUS_BAD_REQUEST);
		}

		if ($this->workspaceGroupPolicy->isNameTaken($spaceId, $newGroupName, $gid)) {
			return new JSONResponse(
				'This group already exists. Please, use another name',
				Http::STATUS_CONFLICT
			);
		}

		// Rename group
		$NCGroup = $this->groupManager->get($gid);
		if (is_null($NCGroup)) {
			return new JSONResponse(['Group with gid ' . $gid . ' does not exists'], Http::STATUS_EXPECTATION_FAILED);
		}
		$NCGroup->setDisplayName($newGroupName);

		$group = GroupFormatter::formatGroups([$NCGroup]);

		return new JSONResponse($group);
	}

	/**
	 * @SpaceAdminRequired
	 * Adds a user to a group.
	 * The function automaticaly adds the user the the corresponding workspace's user group, and to the application
	 * manager group when we are adding a workspace manager
	 *
	 * @var mixed $workspace
	 * @var string $gid
	 * @var string $user
	 */
	#[NoAdminRequired]
	// @todo Rewrite this route
	// I should write : /groups/{gid}/users
	#[FrontpageRoute(verb: 'POST', url: '/api/group/addUser/{spaceId}')]
	public function addUser(string $spaceId, string $gid, string $user): JSONResponse {
		if (!$this->workspaceGroupPolicy->isOwnGroup((int)$spaceId, $gid)) {
			$this->logger->warning("Refused to add the user {$user} to the {$gid} group, which is not a group of the workspace {$spaceId}.");
			return new JSONResponse(['You may only add users to groups of this workspace'], Http::STATUS_FORBIDDEN);
		}

		// Makes sure group exist. Only an exact gid is accepted: resolving a
		// display name could target another group than the one checked above.
		$NCGroup = $this->groupManager->get($gid);
		if (is_null($NCGroup)) {
			return new JSONResponse(['Group with gid ' . $gid . ' does not exists'], Http::STATUS_EXPECTATION_FAILED);
		}

		$NCUser = $this->userManager->get($user);
		if (is_null($NCUser)) {
			return new JSONResponse(['message' => 'User not found'], Http::STATUS_NOT_FOUND);
		}

		// Adds user to group
		$NCGroup->addUser($NCUser);

		// Adds the user to the application manager group when we are adding a workspace manager
		if ($gid === WorkspaceManagerGroup::get($spaceId)) {
			$workspaceUsersGroup = $this->groupManager->get(ManagersWorkspace::WORKSPACES_MANAGERS);
			if (!is_null($workspaceUsersGroup)) {
				$workspaceUsersGroup->addUser($NCUser);
			} else {
				$NCGroup->removeUser($NCUser);
				return new JSONResponse(['Generar error: Group ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' does not exists'],
					Http::STATUS_EXPECTATION_FAILED);
			}
		}

		// Adds user to workspace user group
		// This must be the last action done, when all other previous actions have succeeded
		$UGroup = $this->groupManager->get(UserGroup::get($spaceId));
		$UGroup->addUser($NCUser);

		return new JSONResponse(['message' => 'User ' . $user . ' was added in the ' . $gid . ' group'], Http::STATUS_CREATED);
	}

	/**
	 * Remove a user from a workspace.
	 *
	 * @SpaceAdminRequired
	 *
	 * @param int $spaceId
	 * @param string $user
	 * @return JSONResponse
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/spaces/{spaceId}/users/{user}/groups')]
	public function removeUserFromWorkspace(int $spaceId, string $user): JSONResponse {
		// The groups are read from the workspace of the route, reloaded here,
		// never from the request body, which the client controls.
		$NcUser = $this->userManager->get($user);
		$space = $this->spaceManager->get($spaceId);

		if (is_null($NcUser) || is_null($space)) {
			return new JSONResponse(['message' => 'User or workspace not found'], Http::STATUS_NOT_FOUND);
		}

		// Only the workspace's own groups: an added group may be listed too.
		$gidsStringify = array_filter(
			$this->workspaceGroupPolicy->ownGroupIds($spaceId),
			fn ($gid) => $this->groupManager->isInGroup($NcUser->getUID(), $gid)
		);

		// Makes sure group exist
		foreach ($gidsStringify as $gid) {
			if (!$this->groupManager->groupExists($gid)) {
				throw new \Exception("The $gid group does not exist");
			}
		}

		$groups = array_map(
			fn ($gid) => $this->groupManager->get($gid),
			$gidsStringify
		);

		$groupnames = [];
		foreach ($groups as $group) {
			$group->removeUser($NcUser);
			$groupnames[] = $group->getGID();
		}

		if ($this->userService->canRemoveWorkspaceManagers($NcUser)) {
			$this->adminUserGroup->removeUser($NcUser);
			$workspacesManagersGroup = $this->groupManager->get('WorkspacesManagers');
			$groupnames[] = $workspacesManagersGroup->getGID();
		}

		return new JSONResponse([
			'statuscode' => Http::STATUS_NO_CONTENT,
			'user' => $NcUser->getUID(),
			'groups' => $groupnames
		]);
	}

	/**
	 * @SpaceAdminRequired
	 *
	 * Removes a user from a group
	 * The function also remove the user from all workspace 'subgroup when the user is being removed from the U- group
	 * and from the WorkspacesManagers group when the user is being removed from the GE- group
	 *
	 * @param int $spaceId
	 * @var string $gid
	 * @var string $user
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/api/group/delUser/{spaceId}')]
	public function removeUser(
		IRequest $request,
		int $spaceId,
		string $gid,
		string $user): JSONResponse {
		$cascade = $request->getParam('cascade', false);

		// Checked first, so that the answer never tells whether a group
		// outside the workspace exists.
		if (!$this->workspaceGroupPolicy->isOwnGroup($spaceId, $gid)) {
			$this->logger->warning("Refused to remove the user {$user} from the {$gid} group, which is not a group of the workspace {$spaceId}.");
			return new JSONResponse(['You may only remove users from groups of this workspace'], Http::STATUS_FORBIDDEN);
		}

		$NcUser = $this->userManager->get($user);
		$group = $this->groupManager->get($gid);

		if (is_null($NcUser) || is_null($group)) {
			return new JSONResponse(['message' => 'User or group not found'], Http::STATUS_NOT_FOUND);
		}

		if (!$this->groupManager->isInGroup($NcUser->getUID(), $group->getGID())) {
			throw new \Exception("The {$NcUser->getUID()} user is not present in the {$group->getGID()} group.");
		}

		if (UserGroup::isWorkspaceUserGroupId($group->getGID())
			&& !$cascade) {
			throw new \Exception("You must define cascade to true as parameter in the request to remove the user from {$group->getGID()} group.");
		}

		$groupnames = [];

		$group->removeUser($NcUser);
		$groupnames[] = $group->getGID();

		if (WorkspaceManagerGroup::isWorkspaceAdminGroupId($group->getGID())) {
			if ($this->userService->canRemoveWorkspaceManagers($NcUser)) {
				$this->adminUserGroup->removeUser($NcUser);
				$workspacesManagersGroup = $this->groupManager->get('WorkspacesManagers');
				$groupnames[] = $workspacesManagersGroup->getGID();
			}
		}

		if ($cascade) {
			// The groups are read from the workspace of the route, reloaded
			// here, never from the request body, which the client controls.
			// Only its own groups: an added group may be listed too.
			$gidsStringify = array_filter(
				$this->workspaceGroupPolicy->ownGroupIds($spaceId),
				fn ($gid) => $this->groupManager->isInGroup($NcUser->getUID(), $gid)
			);

			foreach ($gidsStringify as $gid) {
				if (!$this->groupManager->groupExists($gid)) {
					throw new \Exception("The $gid group does not exist");
				}
			}

			$groups = array_map(
				fn ($gid) => $this->groupManager->get($gid),
				$gidsStringify
			);

			foreach ($groups as $group) {
				$group->removeUser($NcUser);
				$groupnames[] = $group->getGID();
			}

			if ($this->userService->canRemoveWorkspaceManagers($NcUser)) {
				$this->adminUserGroup->removeUser($NcUser);
				$workspacesManagersGroup = $this->groupManager->get('WorkspacesManagers');
				$groupnames[] = $workspacesManagersGroup->getGID();
			}
		}

		return new JSONResponse([
			'statuscode' => Http::STATUS_NO_CONTENT,
			'user' => $NcUser->getUID(),
			'groups' => $groupnames
		]);
	}

	/**
	 * @GeneralManagerRequired
	 * @param string|array $groupfolder
	 */
	#[NoAdminRequired]
	// @todo Uncomment this route to convert a groupfolder to workspace.
	// This may be possible from NC25 or NC26.
	// #[FrontpageRoute(verb: 'POST', url: '/spaces/{spaceId}/transfer-users')]
	public function transferUsersToGroups(string $spaceId,
		string|array $groupfolder): JSONResponse {
		if (gettype($groupfolder) === 'string') {
			$groupfolder = json_decode($groupfolder, true);
		}

		$groupsName = array_keys($groupfolder['groups']);

		$groups = GroupFormatter::formatGroups(
			array_merge(
				[
					$this->groupsWorkspace->getWorkspaceManagerGroup($spaceId),
					$this->groupsWorkspace->getUserGroup($spaceId)
				],
				array_map(function ($groupName) {
					return $this->groupManager->get($groupName);
				}, $groupsName)
			)
		);

		$groupsNameFromAdvancedPermissions = GroupFolderManage::filterGroup($groupfolder);

		$allUsers = $this->userWorkspace->getUsersFromGroup($groupsName);
		$usersFromAdvancedPermissions = $this->userWorkspace->getUsersFromGroup($groupsNameFromAdvancedPermissions);

		$this->groupsWorkspace
			->transferUsersToGroup($allUsers, $this->groupsWorkspace->getUserGroup($spaceId));
		$this->groupsWorkspace
			->transferUsersToGroup($usersFromAdvancedPermissions, $this->groupsWorkspace->getWorkspaceManagerGroup($spaceId));
		$this->groupsWorkspace
			->transferUsersToGroup($usersFromAdvancedPermissions, $this->groupManager->get(ManagersWorkspace::WORKSPACES_MANAGERS));

		$users = $this->userFormatter->formatUsers($allUsers, $groupfolder, $spaceId);

		return new JSONResponse([
			'groups' => $groups,
			'users' => (object)$users
		], Http::STATUS_OK);
	}

	/**
	 * @param string $pattern The pattern to search
	 * @param bool $ignoreSpaces (not require) Ignore the workspace groups
	 * @param array<string> $groupsPresents are groups already present
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/groups')]
	public function search(string $pattern, ?bool $ignoreSpaces = null, array $groupsPresents = []): JSONResponse {

		[$groups] = $this->collaboratorSearch->search(
			$pattern,
			[
				IShare::TYPE_GROUP
			],
			false,
			30,
			0
		);

		$groupsSearching = array_map(
			fn ($group) => $group['value']['shareWith'],
			$groups['groups']
		);

		$groupsExact = [];
		if (!empty($groups['exact']['groups'])) {
			$groupsExact[] = $groups['exact']['groups'][0]['value']['shareWith'];
		}

		$groups = array_merge($groupsSearching, $groupsExact);

		$groups = array_map(fn ($group) => $this->groupManager->get($group), $groups);
		// A group returned by the search may no longer exist
		$groups = array_filter($groups, fn ($group) => !is_null($group));

		if (!is_null($ignoreSpaces) && (bool)$ignoreSpaces) {
			$groups = array_filter($groups, function ($group) {
				$gid = $group->getGID();

				return !UserGroup::isWorkspaceGroup($group)
					&& $gid !== ManagersWorkspace::GENERAL_MANAGER
					&& $gid !== ManagersWorkspace::WORKSPACES_MANAGERS;
			});
		}

		$groups = array_filter($groups, fn ($group) => !in_array($group->getGID(), $groupsPresents, true));

		$groupsFormatted = GroupFormatter::formatGroupsWithoutUsersCount($groups);

		uksort($groupsFormatted, 'strcasecmp');

		return new JSONResponse($groupsFormatted);
	}
}
