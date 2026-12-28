<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace DateAndTime\Type;

use DateAndTime\Exception\UnableToBuildClosedDateTimeIntervalException;
use DateMalformedStringException;
use DateTimeImmutable;
use RuntimeException;

/**
 * "ClosedDateTimeInterval" means with FROM and TO dates defined. If any (of both) are missing,
 * then is an "OpenDateTimeInterval", and you need another class, not this one
 */
class ClosedDateTimeInterval
{

    private DateTimeImmutable $from;
    private DateTimeImmutable $to;

    /**
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    public function __construct(DateTimeImmutable $from, DateTimeImmutable $to)
    {
        if ($from > $to) {
            throw UnableToBuildClosedDateTimeIntervalException::buildForDates($from, $to);
        }

        $this->from = $from;
        $this->to = $to;
    }

    public function maximize(): void
    {
        try {
            $this->from = $this->from->modify('midnight');
            $this->to = $this->to->setTime(23, 59, 59, 999999);
        } catch (DateMalformedStringException $e) {
            // Should not really happen
            throw new RuntimeException($e->getMessage(), (int)$e->getCode(), $e);
        }
    }

    /**
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    public static function constructFromRawDateTimeApiFormat(string $from, string $to): self
    {
        return self::constructFromRaw($from, $to, DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT);
    }

    /**
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    public static function constructFromRawDateApiFormat(string $from, string $to): self
    {
        return self::constructFromRaw($from, $to, DateTimeFormatRepo::MYSQL_DATE_FORMAT);
    }

    /**
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    private static function constructFromRaw(string $from, string $to, string $format): self
    {
        $startObj = DateTimeImmutable::createFromFormat($format, $from);
        $endObj = DateTimeImmutable::createFromFormat($format, $to);

        if (($startObj === false) || ($endObj === false)) {
            throw UnableToBuildClosedDateTimeIntervalException::buildForUnparseableDates($from, $to, $format);
        }

        return new self($startObj, $endObj);
    }

    public function getFromMySqlDateTimeFormat(): string
    {
        return $this->from->format(DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT);
    }

    public function getToMySqlDateTimeFormat(): string
    {
        return $this->to->format(DateTimeFormatRepo::MYSQL_DATE_TIME_FORMAT);
    }

    public function getFromMySqlDateFormat(): string
    {
        return $this->from->format(DateTimeFormatRepo::MYSQL_DATE_FORMAT);
    }

    public function getToMySqlDateFormat(): string
    {
        return $this->to->format(DateTimeFormatRepo::MYSQL_DATE_FORMAT);
    }

    public function getIntervalInDays(): int
    {
        return ($this->to->diff($this->from))->days;
    }

    public function contains(DateTimeImmutable $d): bool
    {
        return ($d >= $this->from) && ($d <= $this->to);
    }

    public function getFrom(): DateTimeImmutable
    {
        return $this->from;
    }

    public function getTo(): DateTimeImmutable
    {
        return $this->to;
    }
}
