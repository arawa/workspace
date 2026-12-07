<?php

namespace OCA\Workspace\Tests\Unit\Db;

use OCA\Workspace\Db\Space;
use OCA\Workspace\Db\SpaceMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Files\FileInfo;
use OCP\IDBConnection;
use OCP\Server;
use PHPUnit\Framework\TestCase;

/**
 * Runs against the server's real database (PostgreSQL in the dev
 * environment), as LIKE escaping depends on it. Every test is rolled back.
 */
class SpaceMapperTest extends TestCase {
	private const PREFIX = 'V13-';

	private IDBConnection $db;
	private SpaceMapper $mapper;

	public function setUp(): void {
		$this->db = Server::get(IDBConnection::class);
		$this->mapper = new SpaceMapper($this->db);
		$this->db->beginTransaction();

		$folderId = $this->createGroupfolder();
		foreach (['Alpha21', 'Beta_1', '100Gamma'] as $name) {
			$space = new Space();
			$space->setSpaceName(self::PREFIX . $name);
			$space->setGroupfolderId($folderId);
			$this->mapper->insert($space);
		}
	}

	public function tearDown(): void {
		$this->db->rollBack();
	}

	public function testFindsAnExistingNameWhateverItsCase(): void {
		$this->assertNotFalse($this->mapper->checkSpaceNameExist(self::PREFIX . 'alpha21'));
		$this->assertNotFalse($this->mapper->checkSpaceNameExist(self::PREFIX . 'Beta_1'));
	}

	/**
	 * `_` and `%` used to be wildcards: "Alpha_1" was taken because
	 * "Alpha21" exists, and "%" was taken as soon as one workspace existed.
	 */
	public function testDoesNotTreatUnderscoreOrPercentAsWildcards(): void {
		$this->assertFalse($this->mapper->checkSpaceNameExist(self::PREFIX . 'Alpha_1'));
		$this->assertFalse($this->mapper->checkSpaceNameExist(self::PREFIX . '%'));
	}

	public function testSearchesTheNamesThatContainTheText(): void {
		$this->assertSame(3, $this->mapper->countSpaces(self::PREFIX));
		$this->assertSame(1, $this->mapper->countSpaces(self::PREFIX . 'BETA'));
		$this->assertSame(0, $this->mapper->countSpaces(self::PREFIX . 'Alpha_1'));
		$this->assertSame(0, $this->mapper->countSpaces(self::PREFIX . '%Gamma'));
		$this->assertCount(1, $this->mapper->findAll(null, null, self::PREFIX . 'Beta_1'));
	}

	/**
	 * Without a name, every workspace is counted (PageController::countWorkspaces()).
	 */
	public function testCountsAllTheWorkspacesWithoutAName(): void {
		$this->assertGreaterThanOrEqual(3, $this->mapper->countSpaces(null));
	}

	/**
	 * work_spaces.groupfolder_id references group_folders. The row is written
	 * directly: GroupfolderHelper::createFolder() would also create a storage
	 * and files that the rollback cannot undo.
	 */
	private function createGroupfolder(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('group_folders')
			->values([
				'mount_point' => $qb->createNamedParameter(self::PREFIX . 'folder'),
				'quota' => $qb->createNamedParameter(FileInfo::SPACE_UNLIMITED, IQueryBuilder::PARAM_INT),
			])
			->executeStatement();

		return $qb->getLastInsertId();
	}
}
