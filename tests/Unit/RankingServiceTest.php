<?php

use App\Services\RankingService;

beforeEach(function () {
    $this->ranking = new RankingService();
});

it('ranks values in descending order by default', function () {
    $positions = $this->ranking->rank([1 => 90, 2 => 70, 3 => 80]);

    expect($positions)->toBe([1 => 1, 3 => 2, 2 => 3]);
});

it('assigns tied values the same competition rank', function () {
    // Scores: a=90, b=80, c=80, d=70 => positions 1, 2, 2, 4
    $positions = $this->ranking->rank(['a' => 90, 'b' => 80, 'c' => 80, 'd' => 70]);

    expect($positions)->toBe(['a' => 1, 'b' => 2, 'c' => 2, 'd' => 4]);
});

it('skips ranks following a multiple-way tie', function () {
    $positions = $this->ranking->rank([1 => 50, 2 => 40, 3 => 40, 4 => 40, 5 => 30]);

    expect($positions)->toBe([1 => 1, 2 => 2, 3 => 2, 4 => 2, 5 => 5]);
});

it('supports ascending ranking', function () {
    $positions = $this->ranking->rank([1 => 30, 2 => 10, 3 => 20], descending: false);

    expect($positions)->toBe([2 => 1, 3 => 2, 1 => 3]);
});

it('treats values within the float tolerance as ties', function () {
    $positions = $this->ranking->rank([1 => 80.00005, 2 => 80.0, 3 => 79.0]);

    expect($positions)->toBe([1 => 1, 2 => 1, 3 => 3]);
});

it('returns an empty array when there are no values', function () {
    expect($this->ranking->rank([]))->toBe([]);
});
