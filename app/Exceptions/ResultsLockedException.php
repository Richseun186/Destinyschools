<?php

namespace App\Exceptions;

use RuntimeException;

class ResultsLockedException extends RuntimeException
{
    public static function forSheet(string $context = ''): self
    {
        return new self(
            $context === ''
                ? 'These results are published and locked. An administrator must unlock them before editing.'
                : "Results are locked ({$context}); an administrator must unlock them before editing."
        );
    }
}
