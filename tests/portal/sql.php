<?php
/** Test helper: run one SQL statement against the test database. Usage: php sql.php <config> "<sql>" */
$cfg = require $argv[1];
$pdo = new PDO($cfg['db_dsn'], $cfg['db_user'] ?: null, $cfg['db_pass'] ?: null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$st = $pdo->query($argv[2]);
echo json_encode($st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : []), "\n";
