<?php

namespace OCA\Workspace\Tests\Unit\Validator\Workspace;

use OCA\Workspace\Exception\InvalidParamException;
use OCA\Workspace\Validator\Workspace\ColorValidator;
use OCP\AppFramework\Http;
use PHPUnit\Framework\TestCase;

class ColorValidatorTest extends TestCase {
	public static function validColors(): array {
		return [
			'lowercase' => ['#5ca609'],
			'uppercase' => ['#ACB5AC'],
		];
	}

	/**
	 * @dataProvider validColors
	 */
	public function testAcceptsASixDigitHexadecimalColor(string $color): void {
		(new ColorValidator())->validate($color);

		$this->addToAssertionCount(1);
	}

	public static function invalidColors(): array {
		return [
			'empty' => [''],
			'no hash' => ['5ca609'],
			'3 digits' => ['#abc'],
			'8 digits' => ['#5ca609ff'],
			'not hexadecimal' => ['#5ca60g'],
			'hash elsewhere' => ['5ca#609'],
			'CSS expression' => ['red; background: url(https://example.com/x.png)'],
			'markup' => ['#5ca609"><img src=x>'],
			'trailing newline' => ["#5ca609\n"],
		];
	}

	/**
	 * @dataProvider invalidColors
	 */
	public function testRefusesAnythingElse(string $color): void {
		$this->expectException(InvalidParamException::class);
		$this->expectExceptionCode(Http::STATUS_BAD_REQUEST);

		(new ColorValidator())->validate($color);
	}
}
