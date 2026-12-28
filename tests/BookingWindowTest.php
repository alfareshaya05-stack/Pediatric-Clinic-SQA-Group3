<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../includes/booking-window.php';

final class BookingWindowTest extends TestCase
{
    public function testExactSlotsOnly(): void
    {
        $s = ['start_time'=>'09:00', 'end_time'=>'17:00', 'slot_duration'=>30];
        $now = new DateTimeImmutable('2030-01-07 08:00');
        foreach (['09:00:00', '16:30:00'] as $time) {
            self::assertTrue(withinBookingWindow($s, '2030-01-07', $time, $now));
        }
        foreach (['08:30:00', '16:45:00', '17:00:00', '18:00:00', '09:00', []] as $time) {
            self::assertFalse(withinBookingWindow($s, '2030-01-07', $time, $now));
        }
        self::assertFalse(withinBookingWindow(false, '2030-01-07', '09:00:00', $now));
        self::assertFalse(withinBookingWindow($s, '2030-01-06', '09:00:00', $now));
        self::assertFalse(withinBookingWindow($s, '2030-02-30', '09:00:00', $now));
        self::assertFalse(withinBookingWindow($s, 'today', '09:00:00', $now));
    }
}
