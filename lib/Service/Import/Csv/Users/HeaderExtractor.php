<?php

namespace OCA\Workspace\Service\Import\Csv\Users;

use OCA\Workspace\Service\Import\Csv\CsvHeaderExtractorInterface;

class HeaderExtractor implements CsvHeaderExtractorInterface {
	/** @param array $needles headers as CsvReader gives them: already cleaned and lowercased. */
	public static function getIndex(array $haystack, array $needles): int|bool {
		foreach ($haystack as $key => $value) {
			$index = array_search($value, $needles);
			if ($index !== false) {
				return $index;
			}
		}
		return false;
	}

	/**
	 * @throws \Exception when nothing header is found.
	 */
	public static function getHeaderName(array $needles, array $haystacks): string {
		$found = array_filter(
			$needles,
			fn ($needle) => in_array($needle, $haystacks)
		);

		if (empty($found)) {
			throw new \Exception("The $needles needles is not present in $haystacks haystacks");
		}

		$key = (string)array_values($found)[0];

		return $key;
	}
}
