<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

/**
 * What the checks make of a submission.
 */
enum Verdict
{
    // Kept as is.
    case Clean;
    // Kept, flagged: a false positive can still be read and let through.
    case Suspicious;
    // A robot for sure (trap field filled, sent too fast, forged or replayed
    // form): dropped, while the sender is told it went through — nothing to
    // learn from a refusal.
    case Robot;
    // Too many submissions from this address lately: refused, said so.
    case TooMany;
}
