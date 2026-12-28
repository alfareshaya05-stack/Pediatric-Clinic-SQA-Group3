import re
import unittest
from clinic_checks import guardian, book, monday, request, slots


class SlotReuse(unittest.TestCase):
    def test_cancel_then_rebook(self):
        a, b = guardian(1), guardian(2)
        day = monday(33)
        hour = '09:00:00'
        result = book(a, 1, day, hour)
        self.assertIn('Appointment booked successfully', result)
        ids = re.findall(r'name="cancel_id" value="(\d+)"', result)
        self.assertTrue(ids)
        request(a, 'parent/appointments.php', {'cancel_id': ids[0]})
        self.assertTrue(slots(b, day)[0]['available'])
        self.assertIn('Appointment booked successfully', book(b, 2, day, hour))
        self.assertFalse(slots(a, day)[0]['available'])
