import unittest
from clinic_checks import guardian, slots


class InvalidCalendar(unittest.TestCase):
    def test_impossible_calendar_date(self):
        self.assertEqual(slots(guardian(1), '2032-02-30'), [])
