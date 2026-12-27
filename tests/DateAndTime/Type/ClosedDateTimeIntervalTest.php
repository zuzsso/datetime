<?php

declare(strict_types=1);

namespace DateAndTime\Tests\DateAndTime\Type;

use DateAndTime\Exception\UnableToBuildClosedDateTimeIntervalException;
use DateAndTime\Tests\CustomTestCase;
use DateAndTime\Type\ClosedDateTimeInterval;
use DateMalformedStringException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClosedDateTimeIntervalTest extends CustomTestCase
{


    public static function membershipCases(): iterable
    {
        $from = '2026-07-01 10:00:00 UTC';
        $to = '2026-07-01 12:00:00 UTC';

        yield 'one microsecond before from' => [$from, $to, '2026-07-01 09:59:59.999999 UTC', false];
        yield 'exactly from' => [$from, $to, $from, true];
        yield 'one microsecond after from' => [$from, $to, '2026-07-01 10:00:00.000001 UTC', true];
        yield 'midpoint' => [$from, $to, '2026-07-01 11:00:00 UTC', true];
        yield 'one microsecond before to' => [$from, $to, '2026-07-01 11:59:59.999999 UTC', true];
        yield 'exactly to' => [$from, $to, $to, true];
        yield 'one microsecond after to' => [$from, $to, '2026-07-01 12:00:00.000001 UTC', false];

        // Same UTC interval. The local clock at the end reads earlier than at the start.
        $from = '2026-07-01 12:00:00 Europe/Madrid';
        $to = '2026-07-01 08:00:00 America/New_York';

        yield 'third zone before from' => [$from, $to, '2026-07-01 10:59:59 Europe/London', false];
        yield 'third zone equal to from' => [$from, $to, '2026-07-01 11:00:00 Europe/London', true];
        yield 'third zone inside with half-hour offset' => [$from, $to, '2026-07-01 16:30:00 Asia/Kolkata', true];
        yield 'third zone equal to to' => [$from, $to, '2026-07-01 13:00:00 Europe/London', true];
        yield 'third zone after to' => [$from, $to, '2026-07-01 13:00:01 Europe/London', false];

        $from = '2026-07-01 10:00:00 Europe/London';
        $to = '2026-07-01 12:00:00 Europe/London';

        yield 'clock looks inside but instant is earlier' => [$from, $to, '2026-07-01 11:00:00 Asia/Tokyo', false];
        yield 'clock looks inside but instant is later' => [$from, $to, '2026-07-01 11:00:00 America/New_York', false];

        yield 'identical local times two hours apart' => [
            '2026-07-01 10:00:00 +02:00',
            '2026-07-01 10:00:00 UTC',
            '2026-07-01 09:00:00 UTC',
            true,
        ];

        yield 'end has an earlier calendar date across the date line' => [
            '2027-01-01 00:00:00 +14:00',
            '2026-12-31 01:00:00 -10:00',
            '2026-12-31 10:30:00 UTC',
            true,
        ];

        yield 'one microsecond is a valid interval' => [
            '2026-07-01 12:00:00.000001 +02:00',
            '2026-07-01 10:00:00.000002 UTC',
            '2026-07-01 10:00:00.000002 UTC',
            true,
        ];

        // London jumps from 00:59:59 UTC to 02:00:00 local time.
        yield 'spring clock change' => [
            '2026-03-29 00:59:59 Europe/London',
            '2026-03-29 02:00:01 Europe/London',
            '2026-03-29 01:00:00 UTC',
            true,
        ];

        // Explicit offsets distinguish the two occurrences of 01:30 in London.
        $from = '2026-10-25 01:45:00 +01:00';
        $to = '2026-10-25 02:00:00 Europe/London';

        yield 'first 01:30 precedes interval' => [$from, $to, '2026-10-25 01:30:00 +01:00', false];
        yield 'second 01:30 falls inside' => [$from, $to, '2026-10-25 01:30:00 +00:00', true];

        // Edge case: Start and end are the same
        $date = '2026-07-01 10:00:00 UTC';

        yield 'edge case' => [$date, $date, $date, true];
    }

    /**
     * @throws DateMalformedStringException
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    #[DataProvider('membershipCases')]
    public function testContains(string $from, string $to, string $date, bool $expected): void
    {
        $interval = new ClosedDateTimeInterval(
            new DateTimeImmutable($from),
            new DateTimeImmutable($to),
        );

        self::assertSame($expected, $interval->contains(new DateTimeImmutable($date)));
    }

    public static function invalidIntervals(): iterable
    {
        yield 'reversed in the same zone' => [
            '2026-07-01 12:00:00 UTC',
            '2026-07-01 10:00:00 UTC',
        ];
        yield 'local clocks look ordered but instants are reversed' => [
            '2026-07-01 08:00:00 America/New_York',
            '2026-07-01 12:00:00 Europe/Madrid',
        ];
        yield 'reversed by one microsecond across zones' => [
            '2026-07-01 10:00:00.000002 UTC',
            '2026-07-01 12:00:00.000001 +02:00',
        ];
        yield 'second occurrence precedes first in argument order' => [
            '2026-10-25 01:30:00 +00:00',
            '2026-10-25 01:30:00 +01:00',
        ];
    }

    /**
     * @throws DateMalformedStringException
     */
    #[DataProvider('invalidIntervals')]
    public function testRejectsInvalidInterval(string $from, string $to): void
    {
        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);

        $this->expectException(UnableToBuildClosedDateTimeIntervalException::class);
        new ClosedDateTimeInterval($start, $end);
    }

    public static function validIntervals(): iterable
    {
        yield 'same instant in the same zone' => [
            '2026-07-01 10:00:00 UTC',
            '2026-07-01 10:00:00 UTC',
        ];
        yield 'same instant in different zones' => [
            '2026-07-01 10:00:00 Europe/London',
            '2026-07-01 11:00:00 Europe/Madrid',
        ];
        yield 'same instant in different years' => [
            '2026-12-31 23:00:00 UTC',
            '2027-01-01 00:00:00 Europe/Madrid',
        ];
    }

    /**
     * @throws DateMalformedStringException
     * @throws UnableToBuildClosedDateTimeIntervalException
     */
    #[DataProvider('validIntervals')]
    public function testAcceptsValidInterval(string $from, string $to): void
    {
        $this->expectNotToPerformAssertions();
        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        new ClosedDateTimeInterval($start, $end);
    }
}
