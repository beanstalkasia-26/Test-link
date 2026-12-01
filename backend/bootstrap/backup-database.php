<?php

/**
 * Writes every table of the connected MySQL database to a gzipped SQL file.
 * Returns the number of tables saved and throws if anything cannot be written.
 */
function backupDatabase(PDO $pdo, string $target): int
{
    if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0700, true) && ! is_dir(dirname($target))) {
        throw new RuntimeException('Cannot create the backup folder.');
    }

    $partial = $target.'.part';
    $gz = gzopen($partial, 'wb6');
    if ($gz === false) {
        throw new RuntimeException('Cannot write the backup file.');
    }

    $write = static function (string $line) use ($gz): void {
        if (gzwrite($gz, $line."\n") !== strlen($line) + 1) {
            throw new RuntimeException('The backup file could not be written completely.');
        }
    };

    $write('SET NAMES utf8mb4;');
    $write('SET FOREIGN_KEY_CHECKS=0;');
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        $name = '`'.str_replace('`', '``', $table).'`';
        $create = $pdo->query('SHOW CREATE TABLE '.$name)->fetch(PDO::FETCH_NUM)[1];
        $write('DROP TABLE IF EXISTS '.$name.';');
        $write($create.';');

        foreach ($pdo->query('SELECT * FROM '.$name, PDO::FETCH_ASSOC) as $row) {
            $columns = implode(',', array_map(static fn ($c) => '`'.str_replace('`', '``', $c).'`', array_keys($row)));
            $values = implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
            $write("INSERT INTO {$name} ({$columns}) VALUES ({$values});");
        }
    }

    $write('SET FOREIGN_KEY_CHECKS=1;');
    if (! gzclose($gz) || ! rename($partial, $target)) {
        throw new RuntimeException('The backup file could not be saved.');
    }

    return count($tables);
}
