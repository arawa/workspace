<?php

namespace OCA\Workspace\Tests\Unit\Files\MassiveWorkspaceCreation;

use OCA\Workspace\Files\Connection\Terminal;
use OCA\Workspace\Files\MassiveWorkspaceCreation\Csv;
use PHPUnit\Framework\TestCase;

class CsvTest extends TestCase {
	private string $path;

	public function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'csv');
	}

	public function tearDown(): void {
		unlink($this->path);
	}

	public function testIgnoresBlankRows(): void {
		file_put_contents($this->path, "workspace-name,user,quota\r\n\r\nEspace A,alice,1GB\r\n,,\r\n");

		$rows = (new Csv(new Terminal()))->parser($this->path);

		$this->assertCount(1, $rows);
		$this->assertSame('Espace A', $rows[0]['workspace_name']);
	}
}
