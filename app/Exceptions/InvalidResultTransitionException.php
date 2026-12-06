<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidResultTransitionException extends RuntimeException
{
    public static function make(string $from, string $to): self
    {
        return new self("Cannot move a result sheet from \"{$from}\" to \"{$to}\".");
    }
}
