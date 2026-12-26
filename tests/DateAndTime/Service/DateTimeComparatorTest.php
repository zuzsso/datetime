<?php

declare(strict_types=1);

namespace DateAndTime\Tests\DateAndTime\Service;

use DateAndTime\Tests\CustomTestCase;
use DateAndTime\UseCase\FormatDateTime;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use DateAndTime\Service\DateTimeComparator;
use PHPUnit\Framework\Attributes\DataProvider;

class DateTimeComparatorTest extends CustomTestCase
{
    private DateTimeComparator $sut;

    public function setUp(): void
    {
        parent::setUp();

        $formatDateTime = $this->createMock(FormatDateTime::class);

        $this->sut = new DateTimeComparator($formatDateTime);
    }

    public static function returnsCorrectResultsDataProvider(): array
    {
        $d1 = new DateTimeImmutable();

        $d2 = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2024-04-02 19:23:00');
        $d3 = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2024-04-02 19:23:15');

        $d4 = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            '2024-04-02 19:23:00',
            new DateTimeZone('GMT')
        );

        $d5 = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2024-04-02 19:23:00', new DateTimeZone('PST'));

        return [
            // Same date and time and timezone, duh
            [$d1, $d1, true, 0],
            [$d1, $d1, false, 0],

            // Same time zone, 15 secs diff
            [$d2, $d3, true, 15],
            [$d2, $d3, false, 15],

            // Same time zone, 15 secs diff, reversed operands
            [$d3, $d2, true, 15],
            [$d3, $d2, false, -15],

            // Same date and time, but completely different timezones
            [$d4, $d5, true, 28800],
            [$d4, $d5, false, 28800],

            [$d5, $d4, true, 28800],
            [$d5, $d4, false, -28800]
        ];
    }

    #[DataProvider('returnsCorrectResultsDataProvider')]
    public function testReturnsCorrectResults(
        DateTimeImmutable $d1,
        DateTimeImmutable $d2,
        bool $absolute,
        int $expected
    ): void {
        $actual = $this->sut->getDifferenceInSeconds($d1, $d2, $absolute);

        self::assertEquals($expected, $actual);
    }


    public static function provideEqualDateTimesDataProvider(): array
    {
        return [
            [
                'One microsecond difference',
                '2026-06-15T16:40:00Z',
                '2026-06-15T16:40:00Z',
            ],
            [
                'Identical timestamps with milliseconds',
                '2026-06-15T16:40:00.123Z',
                '2026-06-15T16:40:00.123Z',
            ],
            [
                'Identical timestamps with microseconds',
                '2026-06-15T16:40:00.123456Z',
                '2026-06-15T16:40:00.123456Z',
            ],
            [
                'Equivalent fractional precision',
                '2026-06-15T16:40:00.123Z',
                '2026-06-15T16:40:00.123000Z',
            ],
            [
                'Implicit and explicit zero microseconds',
                '2026-06-15T16:40:00Z',
                '2026-06-15T16:40:00.000000Z',
            ],
            [
                'Same instant with different timezone offsets',
                '2026-06-15T16:40:00.123456Z',
                '2026-06-15T18:40:00.123456+02:00',
            ],
            [
                'Same instant across different calendar days',
                '2026-06-15T23:30:00.123456Z',
                '2026-06-16T01:30:00.123456+02:00',
            ],
            [
                'Maximum microsecond component',
                '2026-06-15T16:40:00.999999Z',
                '2026-06-15T16:40:00.999999Z',
            ]
        ];
    }


    /**
     * @throws DateMalformedStringException
     */
    #[DataProvider('provideEqualDateTimesDataProvider')]
    public function testReturnsTrueForEqualDateTimes(
        string $testTitle,
        string $first,
        string $second,
    ): void {
        $a = new DateTimeImmutable($first);
        $b = new DateTimeImmutable($second);

        self::assertNotSame($a, $b);
        $actual = $this->sut->sameInstantMicroSecondPrecision($a, $b);
        self::assertTrue($actual, "Expected to be the same in test: $testTitle");
    }

    public static function provideDifferentDateTimesDataProvider(): array
    {
        return [
            [
                'One microsecond difference',
                '2026-06-15T16:40:00.123456Z',
                '2026-06-15T16:40:00.123457Z',
            ],
            [
                'One microsecond difference in reverse order',
                '2026-06-15T16:40:00.123457Z',
                '2026-06-15T16:40:00.123456Z',
            ],
            [
                'One microsecond after a whole second',
                '2026-06-15T16:40:00Z',
                '2026-06-15T16:40:00.000001Z',
            ],
            [
                'One microsecond across a second boundary',
                '2026-06-15T16:40:00.999999Z',
                '2026-06-15T16:40:01.000000Z',
            ],
            [
                'One microsecond across a day boundary',
                '2026-06-15T23:59:59.999999Z',
                '2026-06-16T00:00:00.000000Z',
            ],
            [
                'One microsecond across a year boundary',
                '2026-12-31T23:59:59.999999Z',
                '2027-01-01T00:00:00.000000Z',
            ],
            [
                'One millisecond difference',
                '2026-06-15T16:40:00.123Z',
                '2026-06-15T16:40:00.124Z',
            ],
            [
                'One second difference',
                '2026-06-15T16:40:00Z',
                '2026-06-15T16:40:01Z',
            ],
            [
                'One minute difference',
                '2026-06-15T16:40:00Z',
                '2026-06-15T16:41:00Z',
            ],
            [
                'One hour difference',
                '2026-06-15T16:40:00Z',
                '2026-06-15T17:40:00Z',
            ],
            [
                'One day difference',
                '2026-06-15T16:40:00Z',
                '2026-06-16T16:40:00Z',
            ],
            [
                'Identical local time with different timezone offsets',
                '2026-06-15T16:40:00.123456Z',
                '2026-06-15T16:40:00.123456+01:00',
            ],
            [
                'One microsecond difference with different timezone offsets',
                '2026-06-15T16:40:00.123456Z',
                '2026-06-15T18:40:00.123457+02:00',
            ]
        ];
    }

    /**
     * @throws DateMalformedStringException
     */
    #[DataProvider('provideDifferentDateTimesDataProvider')]
    public function testReturnsFalseForDifferentDateTimes(
        string $testTitle,
        string $first,
        string $second,
    ): void {
        $a = new DateTimeImmutable($first);
        $b = new DateTimeImmutable($second);

        self::assertNotSame($a, $b);
        $actual = $this->sut->sameInstantMicroSecondPrecision($a, $b);
        self::assertFalse($actual, "Expected to be different: $testTitle");
    }

}
