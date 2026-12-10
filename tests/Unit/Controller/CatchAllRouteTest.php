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

use OCA\Workspace\Controller\PageController;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use PHPUnit\Framework\TestCase;

/**
 * Attribute routes are registered in no set order, so the catch-all route of
 * PageController::index, which serves the page on reload of a frontend route,
 * must match none of the other GET routes of the app: whichever is registered
 * first would answer. This test fails when its path overlaps one of them.
 */
class CatchAllRouteTest extends TestCase {
	private const CONTROLLER_DIR = __DIR__ . '/../../../lib/Controller';
	private const CONTROLLER_NAMESPACE = 'OCA\\Workspace\\Controller\\';

	/**
	 * The routes of src/router.js, as the browser reloads them.
	 *
	 * @return array<string, array{string}>
	 */
	public static function frontendPathProvider(): array {
		return [
			'hub' => ['hub/5'],
			'hub, trailing slash' => ['hub/5/'],
			'workspace' => ['5'],
			'workspace, trailing slash' => ['5/'],
			'workspace, former URL' => ['workspace/5'],
			'group' => ['group/5/SPACE-G-RH-5'],
			'not found' => ['not-found'],
			'not found, trailing slash' => ['not-found/'],
		];
	}

	/**
	 * @dataProvider frontendPathProvider
	 */
	public function testTheCatchAllRouteServesTheFrontendRoutes(string $path): void {
		$this->assertMatchesRegularExpression($this->catchAllPattern(), $path);
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function getRouteProvider(): array {
		$cases = [];

		foreach (glob(self::CONTROLLER_DIR . '/*Controller.php') ?: [] as $file) {
			$class = new \ReflectionClass(self::CONTROLLER_NAMESPACE . basename($file, '.php'));

			foreach ($class->getMethods() as $method) {
				foreach ($method->getAttributes(FrontpageRoute::class) as $attribute) {
					$route = $attribute->newInstance()->toArray();

					if ($route['verb'] !== 'GET' || isset($route['postfix']) || $route['url'] === '/') {
						continue;
					}

					// Any value fills a placeholder: a number is the strictest test
					// for the frontend routes that take an id
					$path = preg_replace('/\{[^}]+\}/', '3', ltrim($route['url'], '/'));
					$cases["{$class->getShortName()}::{$method->getName()} {$route['url']}"] = [$path];
				}
			}
		}

		return $cases;
	}

	/**
	 * @dataProvider getRouteProvider
	 */
	public function testTheCatchAllRouteLeavesTheOtherGetRoutesAlone(string $path): void {
		$this->assertDoesNotMatchRegularExpression($this->catchAllPattern(), $path);
	}

	/**
	 * The path requirement of the catch-all route, anchored as the router anchors it.
	 */
	private function catchAllPattern(): string {
		$method = new \ReflectionMethod(PageController::class, 'index');

		foreach ($method->getAttributes(FrontpageRoute::class) as $attribute) {
			$route = $attribute->newInstance()->toArray();

			if (($route['postfix'] ?? null) === 'catchall') {
				return '#^(?:' . $route['requirements']['path'] . ')$#';
			}
		}

		$this->fail('PageController::index has no catch-all route');
	}
}
