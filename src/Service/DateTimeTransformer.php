<?php

declare(strict_types=1);

namespace DateAndTime\Service;

use DateInterval;
use DateInvalidOperationException;
use DateMalformedStringException;
use DateTimeImmutable;
use DateAndTime\UseCase\TransformDateTime;
use DateTimeZone;
use RuntimeException;

class DateTimeTransformer implements TransformDateTime
{
    /**
     * @throws DateMalformedStringException
     */
    public function removeTime(DateTimeImmutable $dateTimeImmutable): DateTimeImmutable
    {
        return $dateTimeImmutable->modify('midnight');
    }

    /**
     * @throws DateInvalidOperationException
     */
    public function subtractDays(DateTimeImmutable $d, int $days): DateTimeImmutable
    {
        $this->checkStrictlyPositive($days);

        return $d->sub(new DateInterval("P{$days}D"));
    }

    /**
     * @throws DateInvalidOperationException
     */
    public function subtractSeconds(DateTimeImmutable $d, int $seconds): DateTimeImmutable
    {
        $this->checkStrictlyPositive($seconds);

        return $d->sub(new DateInterval("PT{$seconds}S"));
    }

    public function addSeconds(DateTimeImmutable $d, int $seconds): DateTimeImmutable
    {
        $this->checkStrictlyPositive($seconds);

        return $d->add(new DateInterval("PT{$seconds}S"));
    }

    public function addDays(DateTimeImmutable $d, int $days): DateTimeImmutable
    {
        $this->checkStrictlyPositive($days);

        return $d->add(new DateInterval("P{$days}D"));
    }

    private function checkStrictlyPositive(int $value): void
    {
        if ($value <= 0) {
            throw new RuntimeException(
                "This function requires a positive number of days and greater than 0 to substract. Provided: $value"
            );
        }
    }

    public function tranformImmutableToUtc(DateTimeImmutable $d): DateTimeImmutable
    {
        return $d->setTimezone(new DateTimeZone('UTC'));
    }
}
