<?php

namespace OCA\Workspace\Tests\Unit\Validator\Workspace;

use OCA\Workspace\Exception\InvalidParamException;
use OCA\Workspace\Validator\Workspace\ColorValidator;
use OCA\Workspace\Validator\Workspace\WorkspaceEditParamsValidator;
use PHPUnit\Framework\TestCase;

class WorkspaceEditParamsValidatorTest extends TestCase {
	/**
	 * edit() trims the name before validating it: a name made of blanks
	 * arrives empty and must be refused before anything is written.
	 */
	public function testRefusesAnEmptyName(): void {
		$validator = new WorkspaceEditParamsValidator($this->createMock(ColorValidator::class));

		$this->expectException(InvalidParamException::class);

		$validator->validate(['name' => '', 'color' => '#5ca609', 'quota' => null]);
	}
}
