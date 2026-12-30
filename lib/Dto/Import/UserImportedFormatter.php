<?php

namespace OCA\Workspace\Dto\Import;

class UserImportedFormatter {
	public function __construct(
		public string $uid,
		public string $role,
	) {
	}
}
