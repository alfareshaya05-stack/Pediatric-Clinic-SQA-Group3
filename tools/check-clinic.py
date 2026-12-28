"""Black-box assertions on an isolated synthetic Compose deployment."""
import http.cookiejar
import datetime
import importlib.util
import json
import os
from pathlib import Path
import sys
import tempfile
import urllib.parse
import urllib.request
import unittest

URL = 'http://127.0.0.1:' + os.environ.get('APP_PORT', '8080') + '/pediatric-clinic/'


def request(browser, path, values=None):
    body = urllib.parse.urlencode(values).encode() if values else None
    with browser.open(URL + path, body, timeout=10) as response:
        text = response.read().decode()
        if response.status != 200 or 'Fatal error' in text or 'SQLSTATE' in text:
            raise AssertionError('Unexpected application error at ' + path)
        return text


def login(role, account):
    browser = urllib.request.build_opener(urllib.request.ProxyHandler({}),
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    page = request(browser, 'auth/' + role + '-login.php',
                   {'email': account, 'password': accounts[account]})
    if 'dashboard' not in page.lower():
        raise AssertionError('Synthetic login failed for ' + role)
    return browser


def monday(offset):
    today = datetime.date.today()
    shift = int(os.environ.get('CLINIC_TEST_WEEKS', 0))
    return today + datetime.timedelta(days=7 * (offset + shift) - today.weekday())


def guardian(index):
    return login('parent', f'guardian{index}@example.invalid')


def book(browser, index, day, hour):
    return request(browser, 'parent/book-appointment.php', {
        'child_id': index, 'dept_id': 1, 'doctor_id': 1,
        'appointment_date': str(day), 'appointment_time': hour,
        'reason_for_visit': 'Synthetic regression'
    })


def slots(browser, day):
    return json.loads(request(browser, f'api/get-slots.php?doctor_id=1&date={day}'))['slots']


def access_file(argument):
    """Return the synthetic access file, or refuse it.

    It must be demo-access.json below CLINIC_DEMO_ROOT, or by default below the
    runner's temporary directory. Links and '..' are resolved before the check.
    """
    root = os.path.realpath(os.environ.get('CLINIC_DEMO_ROOT') or os.environ.get('RUNNER_TEMP')
                            or tempfile.gettempdir())
    path = os.path.realpath(argument)
    if not path.startswith(root + os.sep) or os.path.basename(path) != 'demo-access.json':
        raise ValueError('Expected demo-access.json below ' + root)
    return path


class ClinicTest(unittest.TestCase):
    def test_seeded_households(self):
        for index in [1, 2]:
            parent = login('parent', f'guardian{index}@example.invalid')
            children = request(parent, 'parent/children.php')
            self.assertIn('Synthetic Child ' + ('One' if index == 1 else 'Two'), children)
            self.assertNotIn('Synthetic Child ' + ('Two' if index == 1 else 'One'), children)


if __name__ == '__main__':
    with open(access_file(sys.argv[1]), encoding='utf-8') as source:
        accounts = json.load(source)
    suite = unittest.defaultTestLoader.loadTestsFromTestCase(ClinicTest)
    sys.modules['clinic_checks'] = sys.modules[__name__]
    for path in sorted(Path('tests/integration').glob('test_*.py')):
        spec = importlib.util.spec_from_file_location(path.stem, path)
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        suite.addTests(unittest.defaultTestLoader.loadTestsFromModule(module))
    result = unittest.TextTestRunner(verbosity=2).run(suite)
    Path('coverage').mkdir(exist_ok=True)
    Path('coverage/integration.json').write_text(json.dumps({
        'tests': result.testsRun, 'failed': [case.id() for case, _ in result.failures],
        'errors': [case.id() for case, _ in result.errors]
    }, indent=2))
    sys.exit(0 if result.wasSuccessful() else 1)
