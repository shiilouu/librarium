<?php
// Saves PHP sessions in the php_sessions table, so logins work on Vercel.
// Pages just use session values as usual, for example $_SESSION['user_id'].
class DbSessionHandler implements SessionHandlerInterface
{
    public function __construct(private PDO $pdo) {}

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare('SELECT data FROM php_sessions WHERE session_id = ?');
        $stmt->execute([$id]);
        return (string) ($stmt->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO php_sessions (session_id, data, last_activity) VALUES (?, ?, now())
             ON CONFLICT (session_id)
             DO UPDATE SET data = EXCLUDED.data, last_activity = now()'
        );
        return $stmt->execute([$id, $data]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE session_id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $maxLifetime): int|false
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM php_sessions WHERE last_activity < now() - (? * interval '1 second')"
        );
        $stmt->execute([$maxLifetime]);
        return $stmt->rowCount();
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_save_handler(new DbSessionHandler($pdo), true);
    session_start();
}
