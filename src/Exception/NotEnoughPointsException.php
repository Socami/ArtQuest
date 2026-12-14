<?php

namespace App\Exception;

final class NotEnoughPointsException extends \RuntimeException
{
    public function __construct(
        public readonly int $cost,
        public readonly int $balance,
    ) {
        parent::__construct(\sprintf('This action costs %d points, the user has %d.', $cost, $balance));
    }
}
