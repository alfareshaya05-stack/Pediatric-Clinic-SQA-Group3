import os
from pathlib import Path
import tempfile
import unittest
from unittest import mock
from clinic_checks import access_file


class AccessPath(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        base = Path(folder.name).resolve()
        self.root, self.outside = base / 'demo', base / 'demo-other'
        for place in [self.root, self.outside]:
            place.mkdir()
            (place / 'demo-access.json').write_text('{}')
        (self.root / 'other.json').write_text('{}')
        patch = mock.patch.dict(os.environ, CLINIC_DEMO_ROOT=str(self.root))
        patch.start()
        self.addCleanup(patch.stop)

    def refused(self, path):
        with self.assertRaises(ValueError):
            access_file(str(path))

    def test_file_below_the_root_is_accepted(self):
        expected = self.root / 'demo-access.json'
        self.assertEqual(access_file(str(expected)), str(expected))

    def test_paths_outside_the_root_are_refused(self):
        self.refused(self.outside / 'demo-access.json')
        self.refused(self.root / '..' / 'demo-other' / 'demo-access.json')

    def test_other_files_are_refused(self):
        self.refused(self.root / 'other.json')
        self.refused(self.root)

    def test_link_out_of_the_root_is_refused(self):
        link = self.root / 'link'
        try:
            link.symlink_to(self.outside, target_is_directory=True)
        except OSError:
            self.skipTest('This account cannot create links')
        self.refused(link / 'demo-access.json')
