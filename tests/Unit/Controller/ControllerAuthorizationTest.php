<?php

declare(strict_types=1);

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

namespace OCA\Workspace\Tests\Unit\Controller;

use OC\AppFramework\Utility\ControllerMethodReflector;
use OCA\Workspace\Attribute\GeneralManagerRequired;
use OCA\Workspace\Attribute\WorkspaceManagerRequired;
use OCA\Workspace\Attribute\WorkspaceMemberRequired;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * `#[NoAdminRequired]` lifts Nextcloud's own "admin only" check, so a method
 * carrying it is open to every user who can reach the app unless one of the
 * app's authorization attributes closes it again. Two OCS routes once carried
 * `#[WorkspaceManagerGroup]` — a service class, not an attribute — instead of
 * `#[WorkspaceManagerRequired]`, and so were open to any user.
 *
 * This test fails when a `#[NoAdminRequired]` method carries none of the app's
 * authorization attributes and is not listed in OPEN_TO_EVERY_APP_USER.
 */
class ControllerAuthorizationTest extends TestCase {
	private const CONTROLLER_DIR = __DIR__ . '/../../../lib/Controller';
	private const CONTROLLER_NAMESPACE = 'OCA\\Workspace\\Controller\\';

	private const AUTHORIZATION_ATTRIBUTES = [
		WorkspaceManagerRequired::class,
		GeneralManagerRequired::class,
		WorkspaceMemberRequired::class,
	];

	/**
	 * Methods deliberately open to every user of the app, with the reason.
	 * Adding one here is a security decision: say why it is safe.
	 */
	private const OPEN_TO_EVERY_APP_USER = [
		'WorkspaceApiOcsController::findAll' => 'filters the workspaces by the current user itself',
		'WorkspaceController::countWorkspaces' => 'counts only the workspaces of the current user, or all of them for a General Manager',
		'WorkspaceController::findAll' => 'filters the workspaces by the user groups of the current user, or lists all of them for a General Manager',
		'WorkspaceController::find' => 'answers 404 unless the current user is a General Manager or a member of the workspace',
		'WorkspaceController::findManagers' => 'leaves out the workspaces the current user is neither a General Manager nor a member of',
		'WorkspaceController::getFolderUrl' => 'returns the URL of the workspace folder and whether the current user is in its user group',
		'HubController::getAppIcon' => 'returns the public icon of an installed app',
		'GroupController::search' => 'delegates to the collaborator search, which applies the sharing restrictions of the current user',
		'PageController::index' => 'renders the app page: the initial state only holds the role of the current user',
		'WorkspaceController::createWorkspace' => 'checks UserService::canCreateWorkspace() itself, as the rule combines two roles and an app setting',
	];

	/**
	 * @return array<string, array{class-string}>
	 */
	public static function controllerProvider(): array {
		$cases = [];

		foreach (glob(self::CONTROLLER_DIR . '/*Controller.php') ?: [] as $path) {
			$name = basename($path, '.php');
			$cases[$name] = [self::CONTROLLER_NAMESPACE . $name];
		}

		return $cases;
	}

	/**
	 * @dataProvider controllerProvider
	 * @param class-string $controller
	 */
	public function testEveryNoAdminRequiredMethodIsAuthorized(string $controller): void {
		$shortName = (new \ReflectionClass($controller))->getShortName();

		foreach ($this->noAdminRequiredMethods($controller) as $method) {
			$key = "{$shortName}::{$method->getName()}";

			if (array_key_exists($key, self::OPEN_TO_EVERY_APP_USER)) {
				continue;
			}

			$this->assertTrue(
				$this->hasAuthorizationAttribute($method),
				"{$key} carries #[NoAdminRequired] but none of the app's authorization attributes"
				. ' (' . implode(', ', array_map(fn ($c) => '#[' . substr(strrchr($c, '\\'), 1) . ']', self::AUTHORIZATION_ATTRIBUTES)) . '),'
				. ' so any user who can reach the app can call it. Add one, or list the method in'
				. ' OPEN_TO_EVERY_APP_USER with the reason it is safe.'
			);
		}

		$this->addToAssertionCount(1);
	}

	/**
	 * Keeps the allowlist honest: an entry must name a method that still exists,
	 * still carries #[NoAdminRequired], and still has no authorization attribute.
	 */
	public function testTheAllowlistHasNoStaleEntry(): void {
		foreach (array_keys(self::OPEN_TO_EVERY_APP_USER) as $key) {
			[$shortName, $methodName] = explode('::', $key);
			$controller = self::CONTROLLER_NAMESPACE . $shortName;

			$this->assertTrue(method_exists($controller, $methodName), "{$key} is listed but does not exist.");

			$method = new \ReflectionMethod($controller, $methodName);

			$this->assertNotEmpty(
				$method->getAttributes(NoAdminRequired::class),
				"{$key} is listed but no longer carries #[NoAdminRequired]: remove it from the list."
			);

			$this->assertFalse(
				$this->hasAuthorizationAttribute($method),
				"{$key} is listed but now carries an authorization attribute: remove it from the list."
			);
		}
	}

	/**
	 * @return list<\ReflectionMethod>
	 */
	private function noAdminRequiredMethods(string $controller): array {
		$methods = (new \ReflectionClass($controller))->getMethods(\ReflectionMethod::IS_PUBLIC);

		return array_values(array_filter(
			$methods,
			fn (\ReflectionMethod $method) => $method->getDeclaringClass()->getName() === $controller
				&& !empty($method->getAttributes(NoAdminRequired::class))
		));
	}

	private function hasAuthorizationAttribute(\ReflectionMethod $method): bool {
		foreach (self::AUTHORIZATION_ATTRIBUTES as $attribute) {
			if (!empty($method->getAttributes($attribute))) {
				return true;
			}
		}

		// Still enforced by IsSpaceAdminMiddleware and IsGeneralManagerMiddleware, read as they read them.
		$reflector = new ControllerMethodReflector(new NullLogger());
		$reflector->reflect($method->getDeclaringClass()->getName(), $method->getName());

		return $reflector->hasAnnotation('SpaceAdminRequired') || $reflector->hasAnnotation('GeneralManagerRequired');
	}
}
