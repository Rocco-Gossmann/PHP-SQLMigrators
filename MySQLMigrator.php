<?php namespace rogoss\SQLMigrators;

class MySQLMigrator {

	const EX_INVALID_VERSION_PARAMETER = 0;
	const EX_INVALID_UPDATER_PARAMETER = 1;
	const EX_DB_VERSION_BIGGER_THAN_REQUIRED_VERSION = 2;

 	/** @param \Closure(int $isVersion, int $shouldBeVersion, \mysqli $db) : bool */
	private $updateFunction = null;

	/**
	 * @param \mysqli $db
	 * @param \Closure(int, int, \mysqli, static):bool $updateFunction
	 */
	public function __construct(
		private \mysqli $db,
		\Closure $updateFunction,
		private string $metaTableName = "_SQLMigrator"
	) {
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
	public function initializeVersion(int $iVersion) : void
	{
		if(!(($this->db->query("SHOW TABLES LIKE '" . $this->metaTableName . "'"))->fetch_assoc())) {

			if(!$this->db->query('CREATE TABLE ' . $this->metaTableName . ' (
				`metaKey` varchar(255) NOT NULL,
				`metaValue` text DEFAULT NULL,
				PRIMARY KEY (`metaKey`)
			) ENGINE=InnoDB'))
				throw new \Exception("failed to create '" . $this->metaTableName . "' => " . $this->db->error);


			$this->db->query("INSERT INTO {$this->metaTableName}(metaKey, metaValue)
				VALUES(
					'info',
					'this tables was created automatically by the rogoss\MySQLMigrator - class'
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


		if ($aData = $this->db->query("SELECT metaValue FROM {$this->metaTableName} WHERE metaKey='migration_version'")->fetch_assoc())
			$isVersion = (int) $aData['metaValue'];

		if($isVersion > $shoutBeVersion)
			throw new \Exception(
				"Your given Database contains a higher _meta.DBVersion, than your application expects",
				self::EX_DB_VERSION_BIGGER_THAN_REQUIRED_VERSION
			);

		if($isVersion === $shoutBeVersion) return;

		if(!$this->db->begin_transaction())
			throw new \Exception("transaction already running");

		try {
			if(!($this->updateFunction)($isVersion, $shoutBeVersion, $this->db, $this))
				throw new \Exception("failed to update. UpdaterFunction returned false. That indicates, that something went wrong. Please make the function 'return true' if all your updates were successfull");

			if (!$this->db->query("INSERT INTO " . $this->metaTableName . "(metaKey, metaValue)
				VALUES ('migration_version', " . (int) $shoutBeVersion . ")
				ON DUPLICATE KEY UPDATE metaValue = VALUES(metaValue)
			")) throw new \Exception("failed to update version number");

			$this->db->commit();
		}
		catch(\Throwable $ex) {
			$this->db->rollback();
			throw($ex);
			exit;
		}
	}
}

