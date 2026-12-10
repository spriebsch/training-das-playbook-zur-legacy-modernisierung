<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

final readonly class FilmCopy
{
    public function __construct(
        public string $inventoryNumber,
        public string $title,
        public FilmFormat $format,
    ) {
    }
}
