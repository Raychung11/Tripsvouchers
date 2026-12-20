<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Admin activity log. Writes to the audit_logs table (already in schema.sql).
 * Never breaks the action it records: a failed write is only logged.
 */
class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, array $meta = []): void
    {
        try {
            Database::run(
                'INSERT INTO audit_logs (user_id, action, entity, entity_id, meta, ip) VALUES (?, ?, ?, ?, ?, ?)',
                [
                    Auth::id(),
                    substr($action, 0, 80),
                    $entity !== null ? substr($entity, 0, 40) : null,
                    $entityId,
                    $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    RateLimit::ip(),
                ]
            );
        } catch (\Throwable $e) {
            if (function_exists('logger')) {
                logger('Audit log write failed: ' . $e->getMessage());
            }
        }
    }
}
