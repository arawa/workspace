<?php

namespace OCA\Workspace\Tests\Unit\AppInfo;

use OCA\Workspace\AppInfo\Application;
use PHPUnit\Framework\TestCase;

class ApplicationTest extends TestCase {
	/**
	 * Middlewares run in the order they are registered. If a "require
	 * existing" one ran before an access check, a user who may not see a
	 * workspace would get a 404 for one that does not exist and a 403 for one
	 * that does. Read from the source: register() would add a group backend
	 * to the server for the rest of the test run.
	 */
	public function testRegistersTheExistenceChecksLast(): void {
		$source = file_get_contents((new \ReflectionClass(Application::class))->getFileName());
		preg_match_all('/registerMiddleware\((\w+)::class\)/', $source, $matches);

		$this->assertSame(
			['RequireExistingSpaceMiddleware', 'RequireExistingUsersMiddleware', 'RequireExistingGroupMiddleware'],
			array_slice($matches[1], -3)
		);
	}
}
