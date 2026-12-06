<?php

use App\Services\GradingService;
use Database\Seeders\GradingScaleSeeder;

beforeEach(function () {
    $this->seed(GradingScaleSeeder::class);
    $this->grading = app(GradingService::class);
});

it('resolves the grade for a percentage across every band', function () {
    expect($this->grading->grade(100))->toBe('A')
        ->and($this->grading->grade(85))->toBe('A')
        ->and($this->grading->grade(70))->toBe('A')
        ->and($this->grading->grade(69.99))->toBe('B')
        ->and($this->grading->grade(60))->toBe('B')
        ->and($this->grading->grade(50))->toBe('C')
        ->and($this->grading->grade(45))->toBe('D')
        ->and($this->grading->grade(40))->toBe('E')
        ->and($this->grading->grade(39.99))->toBe('F')
        ->and($this->grading->grade(0))->toBe('F');
});

it('returns remarks and grade points for a percentage', function () {
    expect($this->grading->remark(75))->toBe('Excellent')
        ->and($this->grading->remark(35))->toBe('Fail')
        ->and($this->grading->gradePoint(75))->toBe(5.0)
        ->and($this->grading->gradePoint(55))->toBe(3.0)
        ->and($this->grading->gradePoint(30))->toBe(0.0);
});

it('rounds the percentage to two decimals before resolving', function () {
    // 69.994 rounds down to 69.99 => B, 69.999 rounds up to 70 => A.
    expect($this->grading->grade(69.994))->toBe('B')
        ->and($this->grading->grade(69.999))->toBe('A');
});
