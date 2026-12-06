<?php

namespace App\Services;

class RankingService
{
    /**
     * Competition-style ranking where ties share a position (1, 2, 2, 4).
     *
     * @param  array<int|string, int|float>  $values  map of [key => score]
     * @return array<int|string, int> map of [key => position]
     */
    public function rank(array $values, bool $descending = true): array
    {
        if ($values === []) {
            return [];
        }

        $sorted = $values;
        $descending ? arsort($sorted) : asort($sorted);

        $positions = [];
        $previous = null;
        $rank = 0;
        $index = 0;

        foreach ($sorted as $key => $value) {
            $index++;

            if ($previous === null || abs((float) $value - (float) $previous) > 0.0001) {
                $rank = $index;
            }

            $positions[$key] = $rank;
            $previous = $value;
        }

        return $positions;
    }
}
