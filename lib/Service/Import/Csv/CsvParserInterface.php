<?php

namespace OCA\Workspace\Service\Import\Csv;

use OCA\Workspace\Service\Import\BasicStreamInterface;

interface CsvParserInterface {
	public function parser(BasicStreamInterface $file): array;
}
