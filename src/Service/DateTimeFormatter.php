<?php

declare(strict_types=1);

namespace DateAndTime\Service;

use DateAndTime\Type\DateTimeFormatRepo;
use DateAndTime\UseCase\FormatDateTime;
use DateAndTime\UseCase\TransformDateTime;
use DateTimeImmutable;
use RuntimeException;

class DateTimeFormatter implements FormatDateTime
{
    private TransformDateTime $transformDateTime;

    public function __construct(TransformDateTime $transformDateTime)
    {
        $this->transformDateTime = $transformDateTime;
    }

    public function fromMySqlDateTimeToImmutable(string $mysqlDateTime): DateTimeImmutable
    {
        $result = DateTimeImmutable::createFromFormat(DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT, $mysqlDateTime);

        if ($result === false) {
            throw new RuntimeException(
                "Could not convert literal '$mysqlDateTime' to Date time format " .
                DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT
            );
        }

        return $result;
    }

    public function fromImmutableToMySqlDateTime(DateTimeImmutable $d): string
    {
        return $d->format(DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT);
    }

    public function fromMySqlDateToImmutable(string $mysqlDate): DateTimeImmutable
    {
        $result = DateTimeImmutable::createFromFormat(DateTimeFormatRepo::MYSQL_DATE_FORMAT, $mysqlDate);

        if ($result === false) {
            throw new RuntimeException(
                "Could not convert literal '$mysqlDate' to Date time format " . DateTimeFormatRepo::MYSQL_DATE_FORMAT
            );
        }

        return $this->transformDateTime->removeTime($result);
    }

    public function fromImmutableToMySqlDate(DateTimeImmutable $d): string
    {
        return $d->format(DateTimeFormatRepo::MYSQL_DATE_FORMAT);
    }

    public function fromImmutableToDateTimeCompact(DateTimeImmutable $d): int
    {
        return (int)$d->format(DateTimeFormatRepo::DATE_TIME_COMPACT);
    }

    public function fromStringToIso8601(string $dateAsString): DateTimeImmutable
    {
        $result = DateTimeImmutable::createFromFormat(DateTimeFormatRepo::ISO_8601, $dateAsString);

        if ($result === false) {
            throw new RuntimeException(
                "Could not convert literal '$dateAsString' to Date time format " . DateTimeFormatRepo::ISO_8601
            );
        }

        return $result;
    }

    public function fromImmutableToIso8601(DateTimeImmutable $d): string
    {
        return $d->format(DateTimeFormatRepo::ISO_8601);
    }
}
