<?php

/**
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
 *
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\Workspace\Service\Workspace;

use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;

class SpaceService {
	public function __construct(
		private SpaceMapper $spaceMapper,
	) {
	}

	public function find($id): ?Space {
		return $this->spaceMapper->find($id);
	}

	public function checkSpaceNameExist(string $spacename): bool {
		$checkSpacename = $this->spaceMapper->checkSpaceNameExist($spacename);

		if (!is_bool($checkSpacename)) {
			if (array_key_exists('space_name', $checkSpacename)) {
				return true;
			}
		}

		return false;
	}
}
