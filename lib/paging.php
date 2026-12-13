<?php
/**
 * Paging for ranked listings (plist.php, tlist.php, ...).
 * URL params: low = first rank to show (default 1), limit = rows per page (1-100, default 100).
 * Bad or missing input falls back to the defaults.
 */
final class Paging
{
    /** @var int first rank to show (also $low) */
    public int $lo;
    /** @var int last rank to show */
    public int $hi;
    /** @var int rows per page */
    public int $limit;
    /** @var int first rank of the previous page (can be below 1) */
    public int $prev_lo;
    /** @var int first rank of the next page */
    public int $next_lo;

    /**
     * Reads ?low= and ?limit= from the request.
     *
     * @return Paging
     */
    public static function fromRequest(): self
    {
        $low = $_GET['low'] ?? 1;
        $limit = $_GET['limit'] ?? 100;
        $p = new self();
        $p->lo = max(1, is_numeric($low) ? (int)$low : 1);
        $p->limit = is_numeric($limit) ? (int)$limit : 100;
        if ($p->limit < 1 || $p->limit > 100) {
            $p->limit = 100;
        }
        $p->hi = $p->lo + $p->limit - 1;
        $p->prev_lo = $p->lo - $p->limit;
        $p->next_lo = $p->lo + $p->limit;
        return $p;
    }
}
