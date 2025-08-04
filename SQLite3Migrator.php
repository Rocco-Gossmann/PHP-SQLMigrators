<?php namespace rogoss\SQLMigrators;

class SQLite3Migrator {

	const EX_INVALID_VERSION_PARAMETER = 1;
	const EX_INVALID_UPDATER_PARAMETER = 2;
	const EX_DB_VERSION_BIGGER_THAN_REQUIRED_VERSION = 3;

 	/** @param \Closure(int $isVersion, int $shouldBeVersion, \mysqli $db) : bool */
	private $updateFunction = null;

	/**
	 * @param \SQLite3 $db - the database instance to update
	 * @param \Closure(int, int, \SQLite3, static):bool $updateFunction - the handler, called if an update is needed
	 * @param string $metaTableName - the table inside the database, that keeps track of the version
	 */
	public function __construct(
		private \SQLite3 $db,
		\Closure $updateFunction,
		private $metaTableName = "_SQLMigrator"
	) {

		if(empty($this->metaTableName)) $this->metaTableName = "_SQLMigrator";

		$this->metaTableName = "{$db->escapeString($this->metaTableName)}";

		$this->updateFunction = (is_null($updateFunction))
			? fn() => false
			: $updateFunction
		;
	}

	/**
	 * @param int $iVersion - the Version, that the current database must have
	 *                        if the database does not have that version
	 *                        it will trigger the, in the __constructor registered, update-function
	 */
	public function initializeVersion(int $iVersion) : void {

		if(!(($this->db->query("SELECT * FROM sqlite_master WHERE tbl_name='{$this->metaTableName}' and type='table'"))->fetchArray())) {

			if(!$this->db->query("CREATE TABLE {$this->metaTableName} (
				`metaKey` TEXT PRIMARY KEY,
				`metaValue`
			)"))
				throw new \Exception("failed to create '{$this->metaTableName}' => " . $this->db->lastErrorMsg());


			$this->db->query("INSERT INTO `{$this->metaTableName}`(metaKey, metaValue)
				VALUES(
					'info',
					'this tables was created automatically by the rogoss\SQLMigrators - class'
				)");
		}

		$shoutBeVersion = (int)$iVersion;
		$isVersion = 0;

		if ($shoutBeVersion <= 0)
			throw new \Exception(
				"given version must be bigger than 0",
				self::EX_INVALID_VERSION_PARAMETER
			);

		if (!($this->updateFunction instanceof \Closure))
			throw new \Exception(
				"given updater is not a \Closure",
				self::EX_INVALID_UPDATER_PARAMETER
			);


		if ($aData = $this->db->query("SELECT metaValue FROM `{$this->metaTableName}` WHERE metaKey='migration_version'")->fetchArray(SQLITE3_ASSOC)) {
			$isVersion = (int) $aData['metaValue'];
		}

		if($isVersion > $shoutBeVersion)
			throw new \Exception(
				"Your given Database contains a higher _meta.DBVersion, than your application expects",
				self::EX_DB_VERSION_BIGGER_THAN_REQUIRED_VERSION
			);

		if($isVersion === $shoutBeVersion) return;

		if(!($this->updateFunction)($isVersion, $shoutBeVersion, $this->db, $this))
			throw new \Exception("failed to update. UpdaterFunction returned false. That indicates, that something went wrong. Please make the function 'return true' if all your updates were successfull");

		$this->db->exec("DELETE FROM `{$this->metaTableName}` WHERE metaKey='migration_version'");

		if (!$this->db->exec("INSERT INTO `{$this->metaTableName}`(metaKey, metaValue) VALUES ('migration_version', " . (int) $shoutBeVersion . ")"))
			throw new \Exception("failed to update version number");

	}

}
