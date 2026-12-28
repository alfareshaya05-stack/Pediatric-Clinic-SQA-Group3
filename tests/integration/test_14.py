import subprocess
import unittest
from datetime import timedelta
from clinic_checks import guardian, monday, book, slots


class DailyCapacity(unittest.TestCase):
    def test_maximum_and_server_check(self):
        # Only in the isolated test deployment. No browser dependency on the admin dashboard.
        script = """
        require 'includes/helpers.php';
        getDB()->exec("INSERT INTO doctor_schedules
          (doctor_id,day_of_week,start_time,end_time,slot_duration,max_appointments,is_active)
          VALUES (1,'Sunday','09:00','10:00',30,1,1)
          ON DUPLICATE KEY UPDATE max_appointments=1");
        """
        subprocess.run(['docker', 'compose', 'exec', '-T', 'app', 'php', '-r', script],
                       timeout=12, capture_output=True, check=True)
        day = monday(5) + timedelta(days=6)
        a, b = guardian(1), guardian(2)
        self.assertIn('Appointment booked successfully', book(a, 1, day, '09:00:00'))
        offered = [s for s in slots(b, day) if s['available']]
        response = book(b, 2, day, '09:30:00')
        self.assertFalse(offered)
        self.assertNotIn('Appointment booked successfully', response)
        self.assertIn('capacity', response.lower())
