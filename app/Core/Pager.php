<?php
declare(strict_types=1);

namespace App\Core;

/** Simple page-by-page listing for admin tables (?page=N). */
class Pager
{
    /**
     * @param string $countSql  SELECT COUNT(*) ... with the same filters
     * @param string $sql       SELECT ... ORDER BY ...  (no LIMIT)
     * @return array{rows: array, page: int, pages: int, total: int, per: int}
     */
    public static function run(string $countSql, string $sql, array $params = [], int $per = 50): array
    {
        $total = (int) Database::value($countSql, $params);
        $pages = max(1, (int) ceil($total / $per));
        $page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $per;
        $rows = Database::all($sql . ' LIMIT ' . (int) $per . ' OFFSET ' . (int) $offset, $params);
        return ['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total, 'per' => $per];
    }
}
