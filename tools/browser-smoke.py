"""Collect rendered, synthetic application evidence on the isolated hosted runner."""
import base64
import json
from pathlib import Path
import re
import subprocess
import sys
import time
from urllib.parse import quote
import urllib.request as http

server = 'http://127.0.0.1:9515'
site = 'http://127.0.0.1:8080/pediatric-clinic/'
output = Path('coverage/screens')
output.mkdir(parents=True, exist_ok=True)


def call(path, payload=None):
    data = None if payload is None else json.dumps(payload).encode()
    request = http.Request(server + path, data, {'Content-Type': 'application/json'})
    with http.urlopen(request, timeout=30) as response:
        return json.load(response)['value']


def segment(value):
    """Accept one WebDriver identifier. Reject separators and dot segments."""
    if not isinstance(value, str) or not re.fullmatch(r'[A-Za-z0-9_-]+(\.[A-Za-z0-9_-]+)*', value):
        raise ValueError('Unexpected WebDriver identifier')
    return quote(value, safe='')


def element(selector):
    row = call(session + '/element', {'using': 'css selector', 'value': selector})
    return session + '/element/' + segment(next(iter(row.values())))


def capture(name, expected):
    if expected not in call(element('body') + '/text'):
        raise RuntimeError('Expected content missing on ' + name)
    image = call(session + '/screenshot')
    (output / (name + '.png')).write_bytes(base64.b64decode(image))


driver = subprocess.Popen(['chromedriver', '--port=9515'], stdout=subprocess.DEVNULL,
                          stderr=subprocess.DEVNULL)
try:
    for _ in range(30):
        try:
            if call('/status')['ready']:
                break
        except OSError:
            time.sleep(0.2)
    chrome = {'browserName': 'chrome', 'goog:chromeOptions': {
        'args': ['--headless=new', '--window-size=1360,950', '--disable-background-networking',
                 '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1']}}
    created = call('/session', {'capabilities': {'alwaysMatch': chrome}})
    session = '/session/' + segment(created['sessionId'])
    call(session + '/url', {'url': site})
    capture('home', 'Training')
    data = json.load(sys.stdin)
    account = 'clinician1@example.invalid'
    call(session + '/url', {'url': site + 'auth/doctor-login.php'})
    for field, value in [('email', account), ('password', data[account])]:
        call(element('input[name=' + field + ']') + '/value', {'text': value})
    call(element('button[type=submit]') + '/click', {})
    capture('doctor', 'Doctor Dashboard')
    call(session + '/url', {'url': site + 'doctor/schedule.php'})
    capture('schedule', 'Week of')
    http.urlopen(http.Request(server + session, method='DELETE'), timeout=10).close()
finally:
    driver.terminate()
    driver.wait(timeout=10)
