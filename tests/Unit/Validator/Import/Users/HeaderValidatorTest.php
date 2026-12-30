<?php

namespace OCA\Workspace\Tests\Unit\Validator\Import\Users;

use OCA\Workspace\Service\Import\FileUploader;
use OCA\Workspace\Validator\Import\Users\HeaderValidator;
use PHPUnit\Framework\TestCase;

class HeaderValidatorTest extends TestCase {
	private string $path;

	public function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'csv');
	}

	public function tearDown(): void {
		unlink($this->path);
	}

	public function testAcceptsHeadersWithCapitalsAndSpaces(): void {
		file_put_contents($this->path, "\u{FEFF} User \u{200B},ROLE\u{00A0}\nalice,u\n");

		$this->assertTrue((new HeaderValidator())->validate(new FileUploader($this->path)));
	}

	public function testRefusesAFileWithoutARoleColumn(): void {
		file_put_contents($this->path, "user,name\nalice,Alice\n");

		$this->assertFalse((new HeaderValidator())->validate(new FileUploader($this->path)));
	}
}
