<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

enum ArchiveError: string
{
    case UnknownFilmCopy = 'Unknown film copy.';
    case FilmCopyUnavailable = 'The film copy is unavailable for that period.';
    case UnknownLoan = 'Unknown loan.';
    case LoanNotIssued = 'The film copy has not been issued.';
    case AlreadyReturned = 'The film copy has already been returned.';
    case ReturnBeforeIssue = 'The return date is before the issue date.';
}
