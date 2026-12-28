# Upgrade an existing demo schema

Back up first. Inspect SHOW CREATE TABLE appointments. Apply once only where the
old three-column key ends in appointment_time. The atomic replacement retains
cancelled rows for history. Fresh deployments already use the new key.

~~~sql
ALTER TABLE appointments DROP INDEX prevent_double_booking,
    ADD COLUMN active_time TIME GENERATED ALWAYS AS (IF(status='cancelled',NULL,appointment_time)) STORED,
    ADD UNIQUE KEY prevent_double_booking (doctor_id, appointment_date, active_time);
~~~

Verify cancel, rebook and duplicate rejection before admitting traffic.
Restore the snapshot to roll back. Reinstating the old key after reuse
would conflict with retained cancellations.
