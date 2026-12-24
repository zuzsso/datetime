<?php

declare(strict_types=1);

namespace DateAndTime\Exception;

use DateTimeImmutable;
use DateTimeInterface;
use Exception;

class UnableToBuildClosedDateTimeIntervalException extends Exception
{
    public static function buildForDates(DateTimeImmutable $from, DateTimeImmutable $to): self
    {
        $formattedFrom = $from->format(DateTimeInterface::RFC3339_EXTENDED);
        $formattedTo = $to->format(DateTimeInterface::RFC3339_EXTENDED);
        return new self(
            "Date time interval not properly defined. Dates not " .
            "in chronological order. FROM : '$formattedFrom'. TO: '$formattedTo'"
        );
    }

    public static function buildForUnparseableDates(string $from, string $to, string $format): self
    {
        return new self(
            "At least one date not parseable as '$format': From: $from, To: $to"
        );
    }
}
