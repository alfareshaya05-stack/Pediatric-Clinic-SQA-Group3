<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../includes/week.php';

final class WeekTest extends TestCase
{
    public function testPreviousAndNextMondayAcrossYears(): void
    {
        $today = new DateTimeImmutable('2030-01-02');
        foreach (['2029-12-24', '2030-01-07'] as $date) {
            self::assertSame($date, scheduleMonday($date, $today));
        }
    }

    public function testTodayAndInvalidLinks(): void
    {
        foreach ([null, '', [], '2030-02-30', '2030-01-08', 'next monday'] as $value) {
            self::assertSame('2029-12-31', scheduleMonday($value, new DateTimeImmutable('2030-01-02')));
        }
    }
}
