<?php

namespace OCA\Workspace\Service\Import\Csv\Users;

use OCA\Workspace\Dto\Import\UserImportedFormatter;
use OCA\Workspace\Service\Import\BasicStreamInterface;
use OCA\Workspace\Service\Import\Csv\CsvParserInterface;
use OCA\Workspace\Service\Import\Csv\CsvReader;

class Parser implements CsvParserInterface {

	/**
	 * @return UserImportedFormatter[]
	 */
	public function parser(BasicStreamInterface $file): array {
		$users = [];

		$csvReader = new CsvReader($file);

		$uid = HeaderExtractor::getHeaderName($csvReader->headers, Header::DISPLAY_NAME);
		$role = HeaderExtractor::getHeaderName($csvReader->headers, Header::ROLE);

		foreach ($csvReader->read() as $data) {
			$users[] = new UserImportedFormatter(Values::clean($data[$uid]), Values::clean($data[$role]));
		}

		return $users;
	}
}
