<?php

namespace OCA\Workspace\Tests\Unit\Files\Csv\ImportUsers;

use OCA\Workspace\Exceptions\Notifications\InvalidCsvFormatException;
use OCA\Workspace\Files\Csv\ImportUsers\UsersMerger;
use OCA\Workspace\Users\Formatter\UserImportedFormatter;
use OCP\IL10N;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

class UsersMergerTest extends TestCase {
	private UsersMerger $merger;
	private IUser $alice;
	private IUser $bob;

	public function setUp(): void {
		$translate = $this->createMock(IL10N::class);
		$translate->method('t')->willReturnArgument(0);
		$this->merger = new UsersMerger($translate);

		$this->alice = $this->createConfiguredMock(IUser::class, ['getUID' => 'alice']);
		// An LDAP uid, which the file never shows.
		$this->bob = $this->createConfiguredMock(IUser::class, ['getUID' => '8f2a1c3e-uuid']);
	}

	public function testKeepsOneEntryForAUserNamedByUsernameAndByEmail(): void {
		$merged = $this->merger->merge(
			[new UserImportedFormatter('alice', 'u'), new UserImportedFormatter('alice@example.com', 'user'), new UserImportedFormatter('bob', 'WM')],
			['alice' => $this->alice, 'alice@example.com' => $this->alice, 'bob' => $this->bob]
		);

		$this->assertSame(['alice', '8f2a1c3e-uuid'], array_keys($merged));
		$this->assertSame('user', $merged['alice']['role'], '"u" is sent as "user", the only user role the front end knows');
		$this->assertSame('wm', $merged['8f2a1c3e-uuid']['role']);
	}

	public function testRefusesAUserWithDifferentRolesAndNamesTheValuesOfTheFile(): void {
		$this->expectException(InvalidCsvFormatException::class);
		$this->expectExceptionMessage('- bob, bob@example.com');

		$this->merger->merge(
			[new UserImportedFormatter('bob', 'u'), new UserImportedFormatter('bob@example.com', 'wm')],
			['bob' => $this->bob, 'bob@example.com' => $this->bob]
		);
	}
}
