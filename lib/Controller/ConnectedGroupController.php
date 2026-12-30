<?php

namespace OCA\Workspace\Controller;

use OCA\Workspace\Attribute\RequireConnectedGroupInSpace;
use OCA\Workspace\Db\SpaceMapper;
use OCA\Workspace\Formatter\Group\Slugger;
use OCA\Workspace\Helper\GroupfolderHelper;
use OCA\Workspace\Service\Group\AdminUserGroup;
use OCA\Workspace\Service\Group\ConnectableGroupChecker;
use OCA\Workspace\Service\Group\UserGroup;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\RootFolder;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCA\Workspace\Service\Workspace\WorkspaceService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IGroupManager;
use Psr\Log\LoggerInterface;

#[OpenAPI(scope: OpenAPI::SCOPE_IGNORE)]
class ConnectedGroupController extends Controller {
	public function __construct(
		private GroupfolderHelper $folderHelper,
		private LoggerInterface $logger,
		private RootFolder $rootFolder,
		private IGroupManager $groupManager,
		private AdminUserGroup $adminUserGroup,
		private SpaceMapper $spaceMapper,
		private SpaceManager $spaceManager,
		private UserGroup $userGroup,
		private UserService $userService,
		private WorkspaceService $workspaceService,
		private ConnectableGroupChecker $connectableGroupChecker,
		private IAppConfig $appConfig,
	) {
	}

	/**
	 *
	 * Add a group connected to a workspace/groupfolder.
	 *
	 * @SpaceAdminRequired
	 *
	 * @param int $spaceId
	 * @param string $gid
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/workspaces/{spaceId}/connected-groups', requirements: ['spaceId' => '\d+'])]
	public function addGroup(int $spaceId, string $gid): JSONResponse {

		if ($this->appConfig->getAppValueBool('added_group_disabled', false)) {
			return new JSONResponse(
				[
					'message' => 'Adding groups to a workspace is disabled',
					'success' => false
				],
				Http::STATUS_FORBIDDEN
			);
		}

		$group = $this->groupManager->get($gid);

		// The same answer whether the group does not exist or may not be added,
		// so that the request does not reveal which groups exist.
		if ($group === null || !$this->connectableGroupChecker->canBeConnected($group)) {
			$message = sprintf('The group %s cannot be added to a workspace', $gid);

			$this->logger->warning($message);

			return new JSONResponse(
				[
					'message' => $message,
					'success' => false
				],
				Http::STATUS_FORBIDDEN
			);
		}

		$space = $this->spaceMapper->find($spaceId);
		$spaceArray = $this->spaceManager->get($spaceId);

		$this->folderHelper->addApplicableGroup(
			$space->getGroupfolderId(),
			$group->getGid(),
		);

		$dataSpace = $this->spaceManager->get($spaceId);
		foreach ($group->getUsers() as $user) {
			if (!$user->isEnabled()) {
				continue;
			}

			$users[$user->getUID()] = $this->userService->formatUser(
				$user,
				$spaceArray,
				'user'
			);
		};

		foreach ($users as &$user) {
			if (array_key_exists('groups', $user) && $user['is_connected'] === true) {
				array_push($user['groups'], UserGroup::get($space->getSpaceId()));
			}
		}

		$message = sprintf('The %s group is added to the %s workspace.', $group->getGID(), $space->getSpaceName());

		$this->logger->info($message);

		return new JSONResponse([
			'message' => sprintf('The %s group is added to the %s workspace.', $group->getGID(), $space->getSpaceName()),
			'success' => true,
			'users' => $users,
			'slug' => Slugger::slugger($gid),
		]);
	}

	/**
	 * Remove a group connected to a workspace/groupfolder.
	 *
	 * @SpaceAdminRequired
	 */
	#[NoAdminRequired]
	#[RequireConnectedGroupInSpace]
	#[FrontpageRoute(verb: 'DELETE', url: '/workspaces/{spaceId}/connected-groups/{gid}', requirements: ['spaceId' => '\d+'])]
	public function removeGroup(int $spaceId, string $gid) {
		$gid = rawurldecode($gid);
		$space = $this->spaceMapper->find($spaceId);

		$this->folderHelper->removeApplicableGroup(
			$space->getGroupfolderId(),
			$gid
		);

		$message = sprintf('The group %s is removed from the workspace %s', $gid, $space->getSpaceName());

		$this->logger->info($message);

		return new JSONResponse([
			'message' => $message,
			'success' => true
		]);
	}
}
