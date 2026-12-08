<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = portal_config();
    $pdo = new PDO($c['db_dsn'], $c['db_user'] ?: null, $c['db_pass'] ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/** Run a prepared statement and return it. All SQL in the portal goes through here. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function audit(string $actorType, ?int $actorId, string $action, ?int $applicationId = null, string $detail = ''): void
{
    q('INSERT INTO audit_log (actor_type, actor_id, action, application_id, detail, ip, created_at) VALUES (?,?,?,?,?,?,?)',
        [$actorType, $actorId, $action, $applicationId, mb_substr($detail, 0, 255), client_ip(), now()]);
}
