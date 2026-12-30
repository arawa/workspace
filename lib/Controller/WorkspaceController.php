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

use OCA\Workspace\Attribute\WorkspaceMemberRequired;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Exception\NotFoundException;
use OCA\Workspace\Exception\Notification\BadRequestException;
use OCA\Workspace\Formatter\User\UserFormatter;
use OCA\Workspace\Formatter\Workspace\WorkspaceFormatter;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\AdminUserGroup;
use OCA\Workspace\Service\Group\ConnectedGroupsService;
use OCA\Workspace\Service\Group\ManagersWorkspace;
use OCA\Workspace\Service\Group\WorkspaceManagerGroup;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\RootFolder;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class WorkspaceController extends Controller {

	private const MAX_WORKSPACES_PER_REQUEST = 100;

	public function __construct(
		IRequest $request,
		private GroupfolderHelper $folderHelper,
		private IGroupManager $groupManager,
		private RootFolder $rootFolder,
		private IUserManager $userManager,
		private LoggerInterface $logger,
		private IUserSession $userSession,
		private SpaceMapper $spaceMapper,
		private UserService $userService,
		private WorkspaceFormatter $workspaceFormatter,
		private WorkspaceService $workspaceService,
		private UserFormatter $userFormatter,
		private SpaceManager $spaceManager,
		private IURLGenerator $urlGenerator,
		private ConnectedGroupsService $connectedGroups,
		private IAppConfig $appConfig,
		private AdminUserGroup $adminUserGroup,
		public $AppName,
	) {
		parent::__construct($AppName, $request);
	}

	/**
	 * @param string $spaceName it's the space name
	 * @return string whithout the blank to start and end of the space name
	 * @todo move this method
	 */
	private function deleteBlankSpaceName(string $spaceName): string {
		return trim($spaceName);
	}

	/**
	 * @param string $spaceName
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/workspaces')]
	public function createWorkspace(string $spaceName): JSONResponse {
		// The rule combines two roles and an app setting, which no annotation
		// expresses: it is checked here. An earlier `@WorkspaceManagerAccessMiddleware`
		// annotation was read by no middleware and protected nothing.
		if (!$this->userService->canCreateWorkspace()) {
			return new JSONResponse(['message' => 'You are not allowed to create a workspace'], Http::STATUS_FORBIDDEN);
		}

		$workspaceManagersCanCreateWorkspace
			= $this->userService->isSpaceManager()
			&& $this->appConfig->getAppValueBool('allow_wm_workspace_creation', false)
		;

		$workspace = $this->spaceManager->create($spaceName);

		if ($workspaceManagersCanCreateWorkspace) {
			$spaceId = $workspace['id'];
			$this->spaceManager->addUserAsWorkspaceManager(
				$spaceId,
				$this->userSession->getUser()->getUID()
			);

			$workspace = $this->spaceManager->get($spaceId);
		}

		return new JSONResponse(
			array_merge(
				$workspace,
				[ 'statuscode' => Http::STATUS_CREATED ]
			)
		)
		;
	}

	/**
	 *
	 * Deletes the workspace, and the corresponding groupfolder and groups
	 *
	 * @GeneralManagerRequired
	 * @param int $spaceId
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/workspaces/{spaceId}', requirements: ['spaceId' => '\d+'])]
	public function destroy(int $spaceId): JSONResponse {
		$space = $this->spaceManager->get($spaceId);
		$groups = [];
		foreach (array_keys($space['groups']) as $group) {
			$groups[] = $group;
		}

		$this->spaceManager->remove($spaceId);

		return new JSONResponse([
			'http' => [
				'statuscode' => 200,
				'message' => 'The space is deleted.'
			],
			'data' => [
				'name' => $space['name'],
				'groups' => $groups,
				'space_id' => $space['id'],
				'groupfolder_id' => $space['groupfolderId'],
				'state' => 'delete'
			]
		]);
	}

	/**
	 *
	 * Returns a list of all the workspaces that the connected user may use.
	 *
	 * @param string|null $search filter workspaces by name
	 * @param int|null $offset is the page (offset) number for pagination.
	 * @param int|null $limit is the number of workspaces per page.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/workspaces')]
	public function findAll(?string $search = null, ?int $offset = null, ?int $limit = null): JSONResponse {
		if ($this->userService->isUserGeneralAdmin()) {
			$workspaces = $this->workspaceService->getAll($offset, $limit, $search);
		} else {
			$gids = $this->groupManager->getUserGroupIds($this->userSession->getUser());
			$userGroups = array_filter($gids, fn ($gid) => str_starts_with($gid, 'SPACE-U'));
			$spaceIds = count($userGroups) > 0 ? array_map(fn ($gid) => (int)explode('-', $gid)[2], $userGroups) : null;
			$workspaces = $this->workspaceService->getAll($offset, $limit, $search, $this->userSession->getUser()->getUID(), $spaceIds);
		}

		$spaces = [];

		// Same batching as SpaceManager::findAll() (see there for why).
		$foldersById = $this->folderHelper->getAllFoldersWithSize();

		foreach ($workspaces as $workspace) {
			$folderInfo = $foldersById[$workspace['groupfolder_id']] ?? null;

			if ($folderInfo === null) {
				$this->logger->warning("The groupfolder associated with {$workspace['name']} does not seem to exist.");
				continue;
			}

			$spaces[$workspace['name']] = $this->workspaceFormatter->format($workspace, $folderInfo->toArray());
		}

		return new JSONResponse($spaces);
	}

	/**
	 * Returns a workspace that the connected user may use, keyed by its name as in findAll(),
	 * for a page opened on a workspace beyond the first page of the list.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(
		verb: 'GET',
		url: '/workspaces/{spaceId}',
		requirements: ['spaceId' => '\d+'],
	)]
	public function find(int $spaceId): JSONResponse {
		if (!$this->userService->isUserGeneralAdmin() && !$this->userService->isMemberOfSpace($spaceId)) {
			return new JSONResponse([], Http::STATUS_NOT_FOUND);
		}

		try {
			$space = $this->spaceManager->get($spaceId);
		} catch (NotFoundException) {
			return new JSONResponse([], Http::STATUS_NOT_FOUND);
		}

		if ($space === null) {
			return new JSONResponse([], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([$space['name'] => $space]);
	}

	/**
	 * SpaceAdminRequired
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(
		verb: 'GET',
		url: '/workspaces/count'
	)]
	public function countWorkspaces(?string $search = null): JSONResponse {
		// return new JSONResponse([
		// 	'count' => 0
		// ]);
		$currentUser = $this->userSession->getUser();
		$generalManagerGroup = $this->groupManager->get(ManagersWorkspace::GENERAL_MANAGER);

		if ($generalManagerGroup->inGroup($currentUser)) {
			$count = $this->spaceManager->countWorkspaces($search);
		} else {
			$groups = $this->groupManager->getUserGroups($this->userSession->getUser());
			$userGroups = array_filter($groups, fn ($group) => str_starts_with($group->getGID(), 'SPACE-U'));
			$count = count($userGroups);
		}

		return new JSONResponse([
			'count' => $count
		]);
	}

	#[NoAdminRequired]
	#[WorkspaceMemberRequired]
	#[FrontpageRoute(verb: 'GET', url: '/workspaces/{spaceId}/users', requirements: ['spaceId' => '\d+'])]
	public function getUsers(int $spaceId): JSONResponse {

		$space = $this->spaceMapper->find($spaceId);

		$groupfolder = $this->folderHelper
			->getFolder(
				$space->getGroupfolderId(),
				$this->rootFolder->getRootFolderStorageId()
			)
			?->toArray()
		;

		if ($groupfolder === null) {
			return new JSONResponse(
				[
					'message' => 'Failed loading groupfolder ' . $space->getGroupfolderId(),
					'success' => false
				],
				Http::STATUS_BAD_REQUEST);
		}

		$workspace = array_merge($groupfolder, $space->jsonSerialize());
		$users = $this->workspaceService->addUsersInfo($workspace);

		return new JSONResponse($users);
	}

	#[NoAdminRequired]
	#[WorkspaceMemberRequired]
	#[FrontpageRoute(verb: 'GET', url: '/workspaces/{spaceId}/managers', requirements: ['spaceId' => '\d+'])]
	public function getAdmins(int $spaceId): JSONResponse {

		$space = $this->spaceMapper->find($spaceId);

		$groupfolder = $this->folderHelper
			->getFolder(
				$space->getGroupfolderId(),
				$this->rootFolder->getRootFolderStorageId()
			)
			?->toArray()
		;

		if ($groupfolder === null) {
			return new JSONResponse(
				[
					'message' => 'Failed loading groupfolder ' . $space->getGroupfolderId(),
					'success' => false
				],
				Http::STATUS_BAD_REQUEST);
		}

		// The manager group may exist without being attached to the groupfolder
		$users = isset($groupfolder['groups'][WorkspaceManagerGroup::get($spaceId)]) ? $this->getManagerUsers($spaceId) : [];

		return new JSONResponse($this->userFormatter->formatUsers($users, $groupfolder, (string)$spaceId));
	}

	/**
	 * Returns the Workspace Managers of several workspaces at once, keyed by workspace id.
	 * The workspaces the connected user may not see are left out.
	 *
	 * @param string $workspaceIds comma-separated workspace ids, 100 at most
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(
		verb: 'GET',
		url: '/workspaces/managers'
	)]
	public function findManagers(string $workspaceIds): JSONResponse {
		$ids = explode(',', $workspaceIds);

		if (count($ids) > self::MAX_WORKSPACES_PER_REQUEST || array_filter($ids, fn ($id) => !ctype_digit($id))) {
			return new JSONResponse([], Http::STATUS_BAD_REQUEST);
		}

		$spaceIds = array_values(array_unique(array_map('intval', $ids)));
		if (!$this->userService->isUserGeneralAdmin()) {
			$spaceIds = $this->userService->filterMemberSpaceIds($spaceIds);
		}

		if ($spaceIds === []) {
			return new JSONResponse([]);
		}

		// A single query: it also leaves out the workspaces which do not exist
		$managers = [];
		foreach ($this->spaceMapper->findAll(ids: $spaceIds) as $space) {
			// array_values: getUsers() is keyed by uid, which would serialize as an object
			$managers[$space->getSpaceId()] = array_values(array_map(
				fn (IUser $user) => ['uid' => $user->getUID(), 'name' => $user->getDisplayName()],
				$this->getManagerUsers($space->getSpaceId())
			));
		}

		return new JSONResponse($managers);
	}

	/**
	 * @return IUser[] the members of the Workspace Managers group
	 */
	private function getManagerUsers(int $spaceId): array {
		return $this->groupManager->get(WorkspaceManagerGroup::get($spaceId))?->getUsers() ?? [];
	}

	/**
	 * @GeneralManagerRequired
	 * @param int $spaceId of workspace
	 * @param int $quota in bytes
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/workspaces/{spaceId}/quota', requirements: ['spaceId' => '\d+'])]
	public function updateQuota(int $spaceId, int $quota): JSONResponse {

		$space = $this->spaceMapper->find($spaceId);

		if (is_null($space)) {
			throw new \Exception('Workspace does not exist.');
		}

		if (!is_int($quota)) {
			throw new BadRequestException('Error setting quota', 'The quota parameter is not an integer.');
		}

		$space = $this->spaceMapper->find($spaceId);
		$this->folderHelper->setFolderQuota($space->getGroupfolderId(), $quota);

		return new JSONResponse([
			'quota' => $quota,
			'success' => true
		]);
	}

	/**
	 * Returns a list of users whose name matches $term
	 *
	 * The workspace is read on the server, never from the request: the roles
	 * and groups of the users found are those of this workspace only.
	 *
	 * @SpaceAdminRequired
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/workspaces/{spaceId}/users/search', requirements: ['spaceId' => '\d+'])]
	public function lookupUsers(string $term, int $spaceId): JSONResponse {
		$space = $this->spaceManager->get($spaceId);
		$users = $this->workspaceService->autoComplete($term, $space);
		return new JSONResponse($users);
	}

	#[FrontpageRoute(
		verb: 'GET',
		url: '/workspaces/{spaceId}/folder',
		requirements: ['spaceId' => '\d+'],
	)]
	#[NoAdminRequired]
	public function getFolderUrl(int $spaceId): JSONResponse {
		$space = $this->spaceMapper->find($spaceId);
		$groups = $this->spaceManager->findGroupsBySpaceId($spaceId);
		$userGroup = array_values(array_filter($groups, fn ($group) => str_starts_with($group['gid'], 'SPACE-U')));
		$gid = $userGroup[0]['gid'];

		$group = $this->groupManager->get($gid);

		$path = $this->urlGenerator->linkToRoute('files.view.index',
			[
				'dir' => $space->getSpaceName()
			]);

		$url = $this->urlGenerator->getAbsoluteURL($path);

		return new JSONResponse([
			'url' => $url,
			'user_in_group' => $group->inGroup($this->userSession->getUser())
		]);
	}

	/**
	 *
	 * Change a user's role in a workspace
	 *
	 * @SpaceAdminRequired
	 *
	 * @param int $spaceId
	 * @param string $userId
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/workspaces/{spaceId}/users/{userId}/role', requirements: ['spaceId' => '\d+'])]
	public function changeUserRole(int $spaceId, string $userId): JSONResponse {
		// The workspace is the one of the route, already checked by the middleware.
		// The request body is not read for it: it is controlled by the client.
		$user = $this->userManager->get($userId);
		$managerGroup = $this->groupManager->get(WorkspaceManagerGroup::get($spaceId));

		if (is_null($user) || is_null($managerGroup)) {
			return new JSONResponse(['message' => 'User or workspace not found'], Http::STATUS_NOT_FOUND);
		}

		if ($managerGroup->inGroup($user)) {
			// Changing a user's role from admin to user
			$managerGroup->removeUser($user);
			$this->logger->debug('Removing a user from a GE group. Removing it from the ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' group if needed.');
			if ($this->userService->canRemoveWorkspaceManagers($user)) {
				$this->adminUserGroup->removeUser($user);
			}

			return new JSONResponse();
		}

		// Changing a user's role from user to admin: only a member of the workspace
		$space = $this->spaceManager->get($spaceId);
		if (is_null($space) || !$this->userService->isInSpaceGroups($user, $space)) {
			return new JSONResponse(['message' => 'Only a member of the workspace can become its manager'], Http::STATUS_FORBIDDEN);
		}

		// Checked before any change, so that a missing group never leaves the user
		// promoted halfway. Adding a user already in a group does nothing.
		$workspacesManagers = $this->groupManager->get(ManagersWorkspace::WORKSPACES_MANAGERS);
		if (is_null($workspacesManagers)) {
			$this->logger->error('The ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' group does not exist: the user was not promoted.');

			return new JSONResponse(['message' => 'The ' . ManagersWorkspace::WORKSPACES_MANAGERS . ' group does not exist'], Http::STATUS_NOT_FOUND);
		}

		$managerGroup->addUser($user);
		$workspacesManagers->addUser($user);

		return new JSONResponse();
	}

	/**
	 *
	 * @SpaceAdminRequired
	 * @param int $spaceId
	 * @param string $newSpaceName
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PATCH', url: '/workspaces/{spaceId}', requirements: ['spaceId' => '\d+'])]
	public function renameSpace(int $spaceId,
		string $newSpaceName): JSONResponse {

		if ($newSpaceName === false
			|| $newSpaceName === null
			|| $newSpaceName === ''
		) {
			throw new BadRequestException('Error renaming the workspace', 'newSpaceName must be provided');
		}

		$space = $this->spaceManager->get($spaceId);
		$newSpaceName = $this->spaceManager->rename($spaceId, $newSpaceName);
		$groups = $this->spaceManager->renameOwnGroups($space, $newSpaceName);

		return new JSONResponse([
			'statuscode' => Http::STATUS_NO_CONTENT,
			'space' => $newSpaceName,
			'groups' => $groups,
		]);
	}
}
