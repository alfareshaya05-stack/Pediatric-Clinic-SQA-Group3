<?php

// Inputs are normalized by the page before these checks.
function parentRegistrationError($name, $email, $pass, $conf): string
{
    if (!$name || !$email || !$pass) return 'Please fill in all required fields.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email address.';
    if (strlen($pass) < 6) return 'Password must be at least 6 characters.';
    if ($pass !== $conf) return 'Passwords do not match.';
    return '';
}

function validCalendarDate(mixed $date): bool
{
    return is_string($date)
        && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
}

function appointmentInputErrors($childId, $deptId, $doctorId, $apptDate, $apptTime, $isUrgent, $urgReason): array
{
    $errors = [];
    if (!$childId)    $errors[] = 'Please select a child.';
    if (!$deptId)     $errors[] = 'Please select a department.';
    if (!$doctorId)   $errors[] = 'Please select a doctor.';
    if (!$apptDate)   $errors[] = 'Please select an appointment date.';
    elseif (!validCalendarDate($apptDate)) $errors[] = 'Invalid calendar date.';
    if (!$apptTime)   $errors[] = 'Please select an appointment time slot.';
    if ($isUrgent && !$urgReason) $errors[] = 'Provide a reason for the urgent appointment.';
    return $errors;
}

// Null lets the endpoint proceed to its schedule lookup.
function slotRequestRejection(int $doctorId, $date, string $today): ?array
{
    if (!$doctorId || !validCalendarDate($date)) {
        return ['slots' => []];
    }
    if (strtotime($date) < strtotime($today)) {
        return ['slots' => [], 'message' => 'Cannot book past dates.'];
    }
    return null;
}
