import unittest
from clinic_checks import login, request


class AdminOverview(unittest.TestCase):
    def test_overview_in_strict_mode(self):
        browser = login('admin', 'administrator@example.invalid')
        page = request(browser, 'admin/dashboard.php')
        self.assertIn('Admin Dashboard', page)
        self.assertIn('Monthly Volume', page)
