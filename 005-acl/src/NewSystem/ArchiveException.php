<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use RuntimeException;

final class ArchiveException extends RuntimeException
{
    public function __construct(public readonly ArchiveError $reason)
    {
        parent::__construct($reason->value);
    }
}
