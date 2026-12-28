<?php
use PHPUnit\Framework\TestCase;

final class CalendarTest extends TestCase
{
    public function testNeitherPathNormalizesAnImpossibleDate(): void
    {
        foreach (['2032-02-30', '2100-02-29', '2031-04-31', '2031-13-01', '2031-01-00', ['today']] as $date) {
            self::assertSame(['slots'=>[]], slotRequestRejection(1, $date, '2028-03-01'));
            self::assertContains('Invalid calendar date.', appointmentInputErrors(1,1,1,$date,'09:00',0,''));
        }
        self::assertNull(slotRequestRejection(1, '2032-02-29', '2028-03-01'));
    }
}
