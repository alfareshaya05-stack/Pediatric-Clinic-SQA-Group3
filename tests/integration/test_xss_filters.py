from html.parser import HTMLParser
import json
import re
import unittest
import urllib.parse
from clinic_checks import book, guardian, login, monday, request

HANDLER = "window.location='?status=%s&date='+this.value"
MARKUP = '\'"><xss-probe>'
SCRIPT = "';probe()//"


class Page(HTMLParser):
    """Decode attributes once, as a browser does before running a handler."""
    def __init__(self, text):
        super().__init__()
        self.tags, self.links, self.dates, self.notes = [], [], [], []
        self.feed(text)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        self.tags.append(tag)
        if tag == 'a' and (attrs.get('href') or '').startswith('?'):
            self.links.append(attrs['href'])
        if tag == 'input' and attrs.get('type') == 'date':
            self.dates.append((attrs.get('value'), attrs.get('onchange')))
        if (attrs.get('onclick') or '').startswith('openNoteModal('):
            self.notes.append(attrs['onclick'])


class AppointmentFilters(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.doctor = login('doctor', 'clinician1@example.invalid')
        cls.parent = guardian(1)

    def page(self, role, **query):
        browser = self.doctor if role == 'doctor' else self.parent
        return Page(request(browser, role + '/appointments.php?' + urllib.parse.urlencode(query)))

    def test_status_cannot_add_markup(self):
        for role in ['doctor', 'parent']:
            with self.subTest(role=role):
                self.assertNotIn('xss-probe', self.page(role, status=MARKUP).tags)

    def test_date_cannot_add_markup(self):
        page = self.page('doctor', date=MARKUP)
        self.assertNotIn('xss-probe', page.tags)
        self.assertEqual(page.dates[0][0], '')

    def test_status_cannot_leave_the_script_string(self):
        self.assertEqual(self.page('doctor', status=SCRIPT).dates[0][1], HANDLER % 'all')

    def test_list_parameters_are_ignored(self):
        for role in ['doctor', 'parent']:
            with self.subTest(role=role):
                self.assertIn('?status=pending', self.page(role, **{'status[]': 'x', 'date[]': 'x'}).links)

    def test_valid_filters_still_work(self):
        page = self.page('doctor', status='cancelled', date='2032-02-29')
        self.assertEqual(page.dates, [('2032-02-29', HANDLER % 'cancelled')])
        self.assertIn('?status=pending&date=2032-02-29', page.links)
        self.assertIn('?status=cancelled', page.links)

    def test_impossible_date_is_ignored(self):
        self.assertEqual(self.page('doctor', date='2031-02-29').dates[0][0], '')

    def test_saved_note_cannot_leave_the_script_string(self):
        day, note = monday(20), "Child's \"note\" <b>\\ \nline two');probe()//"
        book(self.parent, 1, day, '15:30')
        listing = self.page('doctor', date=day)
        self.assertEqual(len(listing.notes), 1)
        number = re.match(r'openNoteModal\((\d+),', listing.notes[0]).group(1)
        request(self.doctor, 'doctor/save-notes.php', {'appointment_id': number, 'doctor_notes': note})
        call = self.page('doctor', date=day).notes[0]
        arguments = json.loads('[' + re.fullmatch(r'openNoteModal\((.*)\)', call, re.S).group(1) + ']')
        self.assertEqual(arguments, [int(number), 'Synthetic Child One', note])
