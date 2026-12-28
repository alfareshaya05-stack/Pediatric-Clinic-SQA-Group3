<?php

function scheduleMonday(mixed $requested, DateTimeImmutable $today): string
{
    $fallback = $today->modify('monday this week')->format('Y-m-d');
    if (!is_string($requested) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $requested)) {
        return $fallback;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $requested);
    if (!$date || $date->format('Y-m-d') !== $requested || $date->format('N') !== '1') {
        return $fallback;
    }
    return $requested;
}
