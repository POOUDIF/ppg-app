<?php


function filterFirstDescendantPositions(array $positions, Int $depth)
{
    $filteredPositions = collect([]);
    foreach ($positions as $position) {
        if ($position['depth'] === $depth) {
            if (!empty($position['position']['positions_now'])) {
                $positions_now = $position['position']['positions_now'];
                $filteredPositions->push(...$positions_now);
            } else {
                $childPosition = array_filter($positions, function ($item) use ($position, $depth) {
                    if (str_contains($item['path'], $position['id_position'] . '.') && $item['depth'] === $depth + 1) {
                        return $item;
                    }
                });
                $filteredSubPositions = filterFirstDescendantPositions($childPosition, $depth + 1);
                $filteredPositions->push(...$filteredSubPositions->toArray());
            }
        }
    }
    return $filteredPositions->unique();
}
