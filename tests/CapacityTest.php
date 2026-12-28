<?php
use PHPUnit\Framework\TestCase;

final class CapacityTest extends TestCase
{
    public function testAtAndBelowLimit(): void
    {
        $s = ['start_time'=>'09:00', 'end_time'=>'10:00', 'slot_duration'=>30, 'max_appointments'=>1];
        self::assertSame([true, true], array_column(buildAppointmentSlots($s, []), 'available'));
        self::assertSame([false, false], array_column(buildAppointmentSlots($s, ['09:00:00']), 'available'));
        $s['max_appointments'] = 0;
        self::assertSame([false, false], array_column(buildAppointmentSlots($s, []), 'available'));
        $s['slot_duration'] = 0;
        self::assertSame([], buildAppointmentSlots($s, []));
    }
}
