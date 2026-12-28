import re
import unittest
from clinic_checks import login, request


class WeekNavigation(unittest.TestCase):
    def test_navigate_across_year(self):
        doctor = login('doctor', 'clinician1@example.invalid')
        def heading(monday):
            page = request(doctor, 'doctor/schedule.php?week=' + monday)
            return re.search(r'Week of ([^<]+)', page).group(1)
        self.assertEqual(heading('2029-12-31'), 'Dec 31 – Jan 6, 2030')
        self.assertEqual(heading('2030-01-07'), 'Jan 7 – Jan 13, 2030')
