<?php

namespace OCA\Workspace\Tests\Unit\Validator\Import;

use OCA\Workspace\Service\Import\FileUploader;
use OCA\Workspace\Validator\Import\StructureValidator;
use PHPUnit\Framework\TestCase;

class StructureValidatorTest extends TestCase {
	private string $path;

	public function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'csv');
	}

	public function tearDown(): void {
		unlink($this->path);
	}

	public function testIgnoresEmptyLines(): void {
		file_put_contents($this->path, "user,role\nalice,u\n\n");

		$this->assertTrue(StructureValidator::checkCommaAllLines(new FileUploader($this->path)));
	}

	public function testIgnoresBlankRows(): void {
		file_put_contents($this->path, "user,role\r\nalice,u\r\n \t\r\n,\r\n,,\r\n\u{00A0},\u{200B}\r\n\xC2\xA0,\xA0\r\n\u{00A0}\r\n\u{200B}\r\n\xA0\r\n");

		$this->assertTrue(StructureValidator::checkCommaAllLines(new FileUploader($this->path)));
	}

	public function testRefusesALineWithoutComma(): void {
		file_put_contents($this->path, "user,role\nalice;u\n");

		$this->assertFalse(StructureValidator::checkCommaAllLines(new FileUploader($this->path)));
	}
}
