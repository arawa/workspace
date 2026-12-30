<?php

namespace OCA\Workspace\Validator\Import\Users;

use OCA\Workspace\Service\Import\BasicStreamInterface;
use OCA\Workspace\Service\Import\Csv\CsvReader;
use OCA\Workspace\Service\Import\Csv\Users\Header;
use OCA\Workspace\Service\Import\Csv\Users\HeaderExtractor;
use OCA\Workspace\Validator\Import\CsvValidatorInterface;

class HeaderValidator implements CsvValidatorInterface {
	public function validate(BasicStreamInterface $file): bool {
		$headers = (new CsvReader($file))->headers;

		return HeaderExtractor::getIndex(Header::DISPLAY_NAME, $headers) !== false
			&& HeaderExtractor::getIndex(Header::ROLE, $headers) !== false;
	}
}
