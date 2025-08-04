# PHP-SQLMigrator

A small lib, that helps with keeping your database-structure up to date.

## Installation
Just copy the desired `...Migrator.php` into your project and use it.

## Available Migrators
- `SQLite3Migrator`
- `MySQLMigrator`

## Example:
```php
<?php

require_once __DIR__ . "/SQLite3Migrator.php";

$db = new SQLite3("database.db", SQLITE3_OPEN_READWRITE|SQLITE3_OPEN_CREATE);

/*
For a MySQL Migrator use this instead:
$migrator = new rogoss\SQLMigrators\MySQLMigrator($db, function ($isVersion, $shouldBeVersion, \mysqli $db) { ... });
*/

$migrator = new rogoss\SQLMigrators\SQLite3Migrator($db, function ($isVersion, $shouldBeVersion, \SQLite3 $db) {

    // NOTE: notice, that we don't break. in any case. The cases are treated like pointers.
    // The whole switch is one bing chain of commands. Depending on the state of the 
    // database, the migrator will jump the the case, that the current database is at.
    // 
    // lets say, the current db is at version 1, the script will then start at`case 1:`, rather than `case 0:`
    switch($isVersion) {

        // the Migrator starts here, if the database has neber been migrated before
        case 0:
            $db -> exec("CREATE table(col1 , col2)");

        // if the database had already been migrated to version 1 before
        // the Migrator starts here
        case 1:
            $db -> exec("CREATE anothertable(col1 , col2)");

        // should you ever need a version 3, of the database, then add a `case 2:`
        // because 2 is the current version of the database



        // This is the final case, if all the above cases had been processed
        // we can return true.
        // only if the migrator returns true, will the script be allowed to continue
        case 99999999999:
            return true;

        default:
            throw new Exception("the database is at a state, not covered by this migration (version: '{$isVersion}')");

    }

});

// Tell the Migrator what version whould be used
$migrator->initializeVersion(2);

?>
```
