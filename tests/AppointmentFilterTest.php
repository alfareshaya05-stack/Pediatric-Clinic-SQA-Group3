<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/** Renders the real appointment pages against the isolated synthetic schema. */
#[RunTestsInSeparateProcesses]
final class AppointmentFilterTest extends TestCase
{
    private const NOTE = "Child's \"note\" <b>\\ \nline two');probe()//";
    private const HANDLER = "window.location='?status=%s&date='+this.value";

    protected function setUp(): void
    {
        if (getenv('CLINIC_RENDER_TESTS') !== '1') {
            self::markTestSkipped('Requires a fresh isolated synthetic schema.');
        }
        self::assertSame('127.0.0.1', DB_HOST);
        self::assertSame('pediatric_clinic', DB_NAME);
    }

    private function page(string $role, array $query): \Dom\HTMLDocument
    {
        session_save_path(sys_get_temp_dir());
        startSession();
        $_SESSION = [$role . '_id' => 1, $role . '_role' => $role];
        $_GET = $query;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = "/pediatric-clinic/$role/appointments.php";
        $_SERVER['HTTP_HOST'] = 'localhost';
        $db = getDB();
        $db->beginTransaction();
        $db->exec('DELETE FROM appointments');
        // Notes reach the database encoded once, as doctor/save-notes.php stores them.
        $db->prepare("INSERT INTO appointments
            (parent_id,child_id,doctor_id,department_id,appointment_date,appointment_time,status,doctor_notes)
            VALUES (1,1,1,1,'2032-02-29','10:30','pending',?),(1,1,1,1,'2032-03-01','11:00','completed',NULL)")
            ->execute([sanitize(self::NOTE)]);
        $previous = getcwd();
        chdir(__DIR__ . '/../' . $role);
        ob_start();
        try {
            require 'appointments.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
            chdir($previous);
            $db->rollBack();
            session_destroy();
        }
        return \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }

    private static function noteCalls(\Dom\HTMLDocument $page): array
    {
        $calls = [];
        foreach ($page->querySelectorAll('button[onclick^="openNoteModal("]') as $button) {
            $list = substr($button->getAttribute('onclick'), strlen('openNoteModal('), -1);
            $calls[] = json_decode("[$list]", true, 8, JSON_THROW_ON_ERROR);
        }
        return $calls;
    }

    public static function unknownStatuses(): iterable
    {
        foreach (['doctor', 'parent'] as $role) {
            yield "$role markup" => [$role, '\'"><xss-probe>'];
            yield "$role script" => [$role, "';probe()//"];
            yield "$role list" => [$role, ['pending']];
            yield "$role other word" => [$role, 'archived'];
        }
    }

    #[DataProvider('unknownStatuses')]
    public function testUnknownStatusShowsTheFullList(string $role, mixed $status): void
    {
        $page = $this->page($role, ['status' => $status]);
        self::assertNull($page->querySelector('xss-probe'));
        self::assertSame('?status=all', $page->querySelector('a.btn-primary[href^="?status="]')->getAttribute('href'));
        self::assertNull($page->querySelector('.card .empty-state'));
        if ($role === 'doctor') {
            self::assertCount(2, self::noteCalls($page));
            self::assertSame(sprintf(self::HANDLER, 'all'),
                $page->querySelector('input[type=date]')->getAttribute('onchange'));
        }
    }

    public static function unusableDates(): iterable
    {
        yield 'markup' => ['"><xss-probe>'];
        yield 'impossible day' => ['2031-02-29'];
        yield 'trailing line' => ["2032-02-29\n"];
        yield 'list' => [['2032-02-29']];
    }

    #[DataProvider('unusableDates')]
    public function testUnusableDateIsIgnored(mixed $date): void
    {
        $page = $this->page('doctor', ['date' => $date]);
        self::assertNull($page->querySelector('xss-probe'));
        self::assertSame('', $page->querySelector('input[type=date]')->getAttribute('value'));
        self::assertCount(2, self::noteCalls($page));
    }

    public function testKnownStatusAndDateFilterTheDoctorList(): void
    {
        $page = $this->page('doctor', ['status' => 'pending', 'date' => '2032-02-29']);
        self::assertCount(1, self::noteCalls($page));
        $field = $page->querySelector('input[type=date]');
        self::assertSame('2032-02-29', $field->getAttribute('value'));
        self::assertSame(sprintf(self::HANDLER, 'pending'), $field->getAttribute('onchange'));
        $links = [];
        foreach ($page->querySelectorAll('a[href^="?status="]') as $link) $links[] = $link->getAttribute('href');
        self::assertContains('?status=completed&date=2032-02-29', $links);
        self::assertSame('?status=pending', end($links), 'The clear link keeps the status');
    }

    public function testSavedNoteStaysOneScriptArgument(): void
    {
        $call = self::noteCalls($this->page('doctor', ['date' => '2032-02-29']))[0];
        self::assertCount(3, $call);
        self::assertIsInt($call[0]);
        self::assertSame(['Synthetic Child One', self::NOTE], array_slice($call, 1));
    }

    public function testDateFilterHasALabel(): void
    {
        $page = $this->page('doctor', []);
        $id = $page->querySelector('input[type=date]')->getAttribute('id');
        self::assertNotEmpty($id);
        $label = $page->querySelector('label[for="' . $id . '"]');
        self::assertNotNull($label);
        self::assertNotSame('', trim($label->textContent));
        self::assertSame(1, $page->querySelectorAll('[id="' . $id . '"]')->length);
    }

    public function testParentSeesWhichFilterIsEmpty(): void
    {
        $page = $this->page('parent', ['status' => 'cancelled']);
        self::assertSame('No cancelled appointments.', trim($page->querySelector('.card .empty-state p')->textContent));
    }
}
