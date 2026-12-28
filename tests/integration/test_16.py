import unittest
from clinic_checks import guardian, book, monday


class WorkingHours(unittest.TestCase):
    def test_boundaries_and_interval(self):
        a = guardian(1)
        for value in ('18:00:00', '17:00:00', '16:45:00', '08:30:00'):
            response = book(a, 1, monday(8), value)
            self.assertNotIn('Appointment booked successfully', response)
            self.assertIn('outside the schedule', response)
        self.assertIn('Appointment booked successfully', book(a, 1, monday(8), '16:30:00'))
