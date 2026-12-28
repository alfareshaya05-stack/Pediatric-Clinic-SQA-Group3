"""Black-box assertions on an isolated synthetic Compose deployment."""
import http.cookiejar
import json
import os
from pathlib import Path
import sys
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


class ClinicTest(unittest.TestCase):
    def test_seeded_households(self):
        for index in [1, 2]:
            parent = login('parent', f'guardian{index}@example.invalid')
            children = request(parent, 'parent/children.php')
            self.assertIn('Synthetic Child ' + ('One' if index == 1 else 'Two'), children)
            self.assertNotIn('Synthetic Child ' + ('Two' if index == 1 else 'One'), children)


if __name__ == '__main__':
    accounts = json.loads(Path(sys.argv[1]).read_text())
    suite = unittest.defaultTestLoader.loadTestsFromTestCase(ClinicTest)
    result = unittest.TextTestRunner(verbosity=2).run(suite)
    Path('coverage').mkdir(exist_ok=True)
    Path('coverage/integration.json').write_text(json.dumps({
        'tests': result.testsRun, 'failed': [case.id() for case, _ in result.failures],
        'errors': [case.id() for case, _ in result.errors]
    }, indent=2))
    sys.exit(0 if result.wasSuccessful() else 1)
