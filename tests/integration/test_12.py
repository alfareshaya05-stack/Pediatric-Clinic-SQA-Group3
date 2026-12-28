import subprocess
import unittest


class ChatHistory(unittest.TestCase):
    def test_scoped_round_trip(self):
        script = """
        require 'includes/helpers.php';
        $key = bin2hex(random_bytes(16));
        saveChatMessage($key, 1, 'parent', 'user', 'training');
        $rows = getChatHistory($key, 16);
        if (count($rows) !== 1 || $rows[0]['message'] !== 'training') exit(1);
        if (getChatHistory($key . '-other', 16)) exit(2);
        """
        out = subprocess.run(['docker', 'compose', 'exec', '-T', 'app', 'php', '-r', script],
                             timeout=12, capture_output=True)
        self.assertEqual(out.returncode, 0, 'Conversation history did not round-trip in isolation')
