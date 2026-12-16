<?php

namespace MoneyfrogCore;

/**
 * Order of the home page's unfiltered ("All") Latest Insights list: one post of each kind in
 * turn (article, outlook, guide), each kind newest first, so a single kind never fills the grid.
 * Pure: the theme supplies the post ids per kind (inc/insights.php).
 */
final class LatestMix
{
    /**
     * @param array<string, int[]> $queues  post ids per kind, newest first
     * @param string[]             $order   kinds in the order they take turns
     * @param int[]                $exclude post ids to leave out (already shown on the page)
     * @return int[] post ids, each at most once; when a kind runs out the others carry on
     */
    public static function interleave(array $queues, array $order, array $exclude): array
    {
        $skip  = array_fill_keys(array_map('intval', $exclude), true);
        $lists = [];
        foreach ($order as $kind) {
            $ids = array_map('intval', $queues[$kind] ?? []);
            $lists[] = array_values(array_filter($ids, static fn (int $id): bool => !isset($skip[$id])));
        }
        $longest = $lists === [] ? 0 : max(array_map('count', $lists));
        $mixed   = [];
        $seen    = [];
        for ($i = 0; $i < $longest; $i++) {
            foreach ($lists as $list) {
                $id = $list[$i] ?? null;
                if ($id !== null && !isset($seen[$id])) {
                    $seen[$id] = true;
                    $mixed[]   = $id;
                }
            }
        }
        return $mixed;
    }
}
