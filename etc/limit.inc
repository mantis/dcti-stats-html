<?php
// Paging for ranked listings (plist.php, tlist.php, ...).
// URL params: low = first rank to show (default 1), limit = rows per page (1-100, default 100).
// Sets: $low/$lo, $hi, $limit, $prev_lo, $next_lo

// Clamp to sane values: bad or missing input falls back to the defaults.
$low   = max(1, (int)($_GET['low'] ?? 1));
$limit = (int)($_GET['limit'] ?? 100);
if ($limit < 1 || $limit > 100) $limit = 100;

// Derived values used by the Back/Next links and page titles.
$lo = $low;
$hi = $low + $limit - 1;
$prev_lo = $lo - $limit;
$next_lo = $lo + $limit;
