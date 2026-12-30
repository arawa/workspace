<?php

namespace OCA\Workspace\Tests\Unit\Service\Import\Csv\Users;

use OCA\Workspace\Service\Import\Csv\Users\Parser;
use OCA\Workspace\Service\Import\Csv\Users\Values;
use OCA\Workspace\Service\Import\FileUploader;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase {
	private string $path;

	public function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'csv');
		file_put_contents($this->path, "user,role\n alice ,U\nbob@example.com\u{00A0}, wm\u{200B} \n");
	}

	public function tearDown(): void {
		unlink($this->path);
	}

	public function testIgnoresSpacesAndInvisibleCharactersAroundValues(): void {
		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertSame('alice', $rows[0]->uid);
		$this->assertSame('U', $rows[0]->role, 'the case is kept, for the error messages');
		$this->assertSame('bob@example.com', $rows[1]->uid);
		$this->assertSame('wm', $rows[1]->role);
	}

	public function testIgnoresEmptyLines(): void {
		file_put_contents($this->path, "user,role\r\n\r\nalice,u\r\n \t\r\n,\r\n,,\r\n\u{00A0},\u{200B}\r\n\xC2\xA0,\xA0\r\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertCount(1, $rows);
		$this->assertSame('alice', $rows[0]->uid);
	}

	public function testIgnoresExtraFields(): void {
		file_put_contents($this->path, "user,role\nalice,u,\nbob,wm,extra,more\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertCount(2, $rows);
		$this->assertSame('alice', $rows[0]->uid);
		$this->assertSame('u', $rows[0]->role);
		$this->assertSame('bob', $rows[1]->uid);
		$this->assertSame('wm', $rows[1]->role);
	}

	public function testReadsALineLongerThan1000Bytes(): void {
		file_put_contents($this->path, "user,role\nalice,u," . str_repeat('comment,', 200) . "\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertCount(1, $rows);
		$this->assertSame('alice', $rows[0]->uid);
	}

	public function testAcceptsRowsShorterThanTheHeader(): void {
		file_put_contents($this->path, "user,role,comment\nalice,u\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertSame('alice', $rows[0]->uid);
		$this->assertSame('u', $rows[0]->role);
	}

	public function testReadsHeadersWrittenWithCapitals(): void {
		file_put_contents($this->path, "User,ROLE\nalice,u\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertSame('alice', $rows[0]->uid);
		$this->assertSame('u', $rows[0]->role);
	}

	public function testReadsAWindows1252ColumnName(): void {
		file_put_contents($this->path, "user,role,Pr\xE9nom\nalice,u,Alice\n");

		$rows = (new Parser())->parser(new FileUploader($this->path));

		$this->assertSame('alice', $rows[0]->uid);
	}

	public function testCleanConvertsAWindows1252Value(): void {
		$this->assertSame('Lefèvre', Values::clean("Lef\xe8vre\xa0"));
	}

	public function testCleanKeepsCharactersInsideTheValue(): void {
		$this->assertSame("ali\tce", Values::clean("\u{200B} ali\tce\t"));
	}
}
