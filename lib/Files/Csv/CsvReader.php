<?php

namespace OCA\Workspace\Files\Csv;

use OCA\Workspace\Files\BasicStreamInterface;
use OCA\Workspace\Files\Csv\ImportUsers\Values;

/**
 * Use CscReader to read without consuming too much memory.
 */
class CsvReader {
	public readonly array $headers;

	public function __construct(
		private BasicStreamInterface $file,
	) {
		$handle = $file->open();
		$headers = fgetcsv($handle, 1000, Separator::COMMA);
		$this->headers = array_map(function ($header) {
			return preg_replace('/[\x00-\x1F\x7F\x{200B}-\x{200D}\x{FEFF}]/u', '', trim($header));
		}, $headers);
		$file->close();
	}

	/**
	 * A blank row is an empty line ([null]), spaces or invisible characters
	 * only, or only commas (",,") as spreadsheets export trailing rows.
	 */
	public static function isBlank(array $row): bool {
		// Each cell is cleaned alone: its encoding is guessed per value.
		foreach ($row as $cell) {
			if (Values::clean((string)$cell) !== '') {
				return false;
			}
		}

		return true;
	}

	public function read(): \Generator {
		$handle = $this->file->open();
		fgetcsv($handle, 1000, Separator::COMMA);

		try {
			while (($data = fgetcsv($handle, 1000, Separator::COMMA)) !== false) {
				if (self::isBlank($data)) {
					continue;
				}

				yield array_combine($this->headers, $data);
			}
		} catch (\Exception $reason) {
			throw new \Exception($reason->getMessage());
		} finally {
			$this->file->close();
		}
	}
}
