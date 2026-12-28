<?php

function withinBookingWindow(array|false $hours, mixed $day, mixed $time, DateTimeImmutable $now): bool
{
    if (!$hours || (int)$hours['slot_duration'] <= 0 || !is_string($time) || !is_string($day)) {
        return false;
    }
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $day)) return false;
    $value = $day . ' ' . $time;
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $now->getTimezone());
    if (!$start || $start->format('Y-m-d H:i:s') !== $value || $start < $now) return false;
    return in_array($time, array_column(buildAppointmentSlots($hours, []), 'time'), true);
}
