import unittest
from datetime import timedelta
from clinic_checks import login, guardian, request, monday, book, slots


class DailyCapacity(unittest.TestCase):
    def test_maximum_and_server_check(self):
        admin = login('admin', 'administrator@example.invalid')
        request(admin, 'admin/schedules.php', {
            'doctor_id': 1, 'day_of_week': 'Sunday', 'start_time': '09:00',
            'end_time': '10:00', 'slot_duration': 30, 'max_appointments': 1, 'is_active': 1
        })
        day = monday(5) + timedelta(days=6)
        a, b = guardian(1), guardian(2)
        self.assertIn('Appointment booked successfully', book(a, 1, day, '09:00:00'))
        offered = [s for s in slots(b, day) if s['available']]
        response = book(b, 2, day, '09:30:00')
        self.assertFalse(offered)
        self.assertNotIn('Appointment booked successfully', response)
        self.assertIn('capacity', response.lower())
