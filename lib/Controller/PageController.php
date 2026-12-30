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

use OCA\Workspace\AppInfo\Application;
use OCA\Workspace\Service\Group\ManagersWorkspace;
use OCA\Workspace\Service\User\UserService;
use OCA\Workspace\Service\Workspace\SpaceManager;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Services\IInitialState;
use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IUserSession;
use OCP\Util;

class PageController extends Controller {
	public function __construct(
		private UserService $userService,
		private IConfig $config,
		private IInitialState $initialState,
		private IUserSession $session,
		private SpaceManager $spaceManager,
		private IGroupManager $groupManager,
		private IAppConfig $appConfig,
		private IAppManager $appManager,
	) {
	}

	/**
	 * Application's main page
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/')]
	// Serves the page on reload of a frontend route (src/router.js), instead of a redirection
	// to NC's homepage. Limited to those routes: attribute routes load in no set order, so a
	// '.*' path could shadow the other GET routes of the app, such as /hub/app/{appName}/icon.
	#[FrontpageRoute(
		verb: 'GET',
		url: '/{path}',
		requirements: ['path' => '(hub/)?\d+/?|workspace/.+|group/.+|not-found/?'],
		postfix: 'catchall'
	)]
	public function index(): TemplateResponse {
		Util::addScript(Application::APP_ID, 'workspace-main');		// js/workspace-main.mjs
		Util::addStyle(Application::APP_ID, 'workspace-main');		// css/workspace-main.css

		// Without Team folders (groupfolders), every workspace call fails:
		// only tell the frontend so that it renders an error page.
		$isGroupfoldersEnabled = $this->appManager->isEnabledForAnyone('groupfolders');
		$this->initialState->provideInitialState('isGroupfoldersEnabled', $isGroupfoldersEnabled);
		if (!$isGroupfoldersEnabled) {
			return new TemplateResponse(
				'workspace',
				'index'
			);
		}

		$this->initialState->provideInitialState('userSession', $this->session->getUser()?->getUID());
		$this->initialState->provideInitialState('isUserGeneralAdmin', $this->userService->isUserGeneralAdmin());
		$this->initialState->provideInitialState('isSpaceManager', $this->userService->isSpaceManager());
		$this->initialState->provideInitialState('aclInheritPerUser', $this->config->getAppValue('groupfolders', 'acl-inherit-per-user', 'false') === 'true');
		$this->initialState->provideInitialState('addedGroupDisabled', $this->appConfig->getAppValueBool('added_group_disabled', false));
		$this->initialState->provideInitialState('allowWmWorkspaceCreation', $this->appConfig->getAppValueBool('allow_wm_workspace_creation', false));

		$currentUser = $this->session->getUser();
		$generalManagerGroup = $this->groupManager->get(ManagersWorkspace::GENERAL_MANAGER);

		if ($generalManagerGroup->inGroup($currentUser)) {
			$count = $this->spaceManager->countWorkspaces();
		} else {
			$groups = $this->groupManager->getUserGroups($this->session->getUser());
			$userGroups = array_filter($groups, fn ($group) => str_starts_with($group->getGID(), 'SPACE-U'));
			$count = count($userGroups);
		}

		$this->initialState->provideInitialState('countWorkspaces', $count);

		// templates/index.php
		return new TemplateResponse(
			'workspace',
			'index'
		);
	}
}
