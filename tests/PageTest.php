<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class PageTest extends TestCase
{
    public static function screens(): iterable
    {
        foreach (['parent', 'admin', 'doctor'] as $account) {
            yield "empty $account" => ['auth', "$account-login", 'Please fill in all fields', false, []];
            yield "unknown $account" => ['auth', "$account-login", 'Invalid', false,
                ['email'=>'missing@example.invalid', 'password'=>generateToken(12)]];
        }
        yield 'invalid reset' => ['auth','forgot-password','Please enter a valid email address',false,
            ['request_reset'=>1, 'email'=>'invalid']];
        yield 'short reset' => ['auth','forgot-password','Password must be at least 6',false,['do_reset'=>1]];
        yield 'empty registration' => ['auth','parent-register','Please fill in all required fields',false,[]];
        $candidate = generateToken(12);
        yield 'duplicate registration' => ['auth','parent-register','An account with this email already exists',false,
            ['full_name'=>'Synthetic Test','email'=>'guardian1@example.invalid','password'=>$candidate,
             'confirm_password'=>$candidate]];
        yield 'missing doctor' => ['parent','book-appointment','Please select a doctor',false,[]];
        yield 'ownership' => ['parent','book-appointment','Invalid child selected',false,['child_id'=>2]];
        yield 'duplicate slot' => ['parent','book-appointment','This time slot has just been taken',true,
            ['child_id'=>1,'doctor_id'=>1,'dept_id'=>1,'appointment_date'=>date('Y-m-d',strtotime('next monday')),
             'appointment_time'=>'10:30:00']];
        $screens = [
            '.' => ['index'=>'Training data only', '404'=>'Page Not Found', 'setup'=>'Setup'],
            'admin' => [
                'appointments'=>'Appointments', 'dashboard'=>'Monthly Volume',
                'departments'=>'Departments', 'doctors'=>'Manage Doctors',
                'notifications'=>'Notifications', 'parents'=>'Parents',
                'schedules'=>'Doctor Schedules', 'settings'=>'Settings',
            ],
            'parent' => [
                'appointments'=>'My Appointments', 'book-appointment'=>'Book Appointment',
                'children'=>'Synthetic Child One', 'dashboard'=>'Dashboard',
                'notifications'=>'Notifications', 'profile'=>'My Profile',
            ],
            'doctor' => [
                'appointments'=>'All Appointments', 'dashboard'=>'Doctor Dashboard',
                'notifications'=>'Notifications', 'patients'=>'My Patients',
                'profile'=>'My Profile', 'schedule'=>'Week of',
            ],
            'auth' => [
                'parent-login'=>'password', 'admin-login'=>'password',
                'doctor-login'=>'password', 'parent-register'=>'password',
                'forgot-password'=>'email',
            ],
        ];
        foreach ($screens as $role => $paths) {
            foreach ($paths as $path => $expected) {
                $path = (string)$path;
                yield "$role/$path" => [$role, $path, $expected, false];
                if (in_array($role, ['parent','doctor','admin'], true)) {
                    yield "populated $role/$path" => [$role, $path, $expected, true];
                }
            }
        }
    }

    #[DataProvider('screens')]
    public function testSyntheticScreen(string $role, string $path, string $expected, bool $populated, ?array $post = null): void
    {
        if (getenv('CLINIC_RENDER_TESTS') !== '1') {
            self::markTestSkipped('Requires a fresh isolated synthetic schema.');
        }
        self::assertSame('127.0.0.1', DB_HOST);
        self::assertSame('pediatric_clinic', DB_NAME);
        session_save_path(sys_get_temp_dir());
        startSession();
        $_SESSION = in_array($role, ['auth','.'], true) ? [] : [$role . '_id' => 1, $role . '_role' => $role];
        $_POST = $post ?? [];
        $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
        $_SERVER['PHP_SELF'] = "/pediatric-clinic/$role/$path.php";
        $_SERVER['REQUEST_URI'] = $_SERVER['PHP_SELF'];
        $_SERVER['HTTP_HOST'] = 'localhost';
        // Each case runs in its own PHP process. Roll back populated views on exit.
        $connection = getDB();
        $fixtureId = null;
        if ($path === 'book-appointment' && $populated && $post !== null) {
            // The booking handler owns its transaction. Seed just one committed
            // row on the isolated test database and remove only that row below.
            $connection->prepare("INSERT INTO appointments
                (parent_id,child_id,doctor_id,department_id,appointment_date,appointment_time)
                VALUES (1,1,1,1,?,'10:30')")->execute([$post['appointment_date']]);
            $fixtureId = (int)$connection->lastInsertId();
        } elseif ($populated) {
            $connection->beginTransaction();
            $connection->exec("INSERT INTO appointments
                (parent_id,child_id,doctor_id,department_id,appointment_date,appointment_time,status,is_urgent)
                VALUES (1,1,1,1,CURDATE(),'10:30','pending',1),
                       (1,1,1,1,CURDATE() - INTERVAL 1 DAY,'11:00','completed',0),
                       (1,1,1,1,CURDATE() + INTERVAL 1 DAY,'11:30','confirmed',0)");
            createNotification(1, $role, 'Training notice', 'Synthetic verification', 'general');
        }
        $previous = getcwd();
        chdir(__DIR__ . '/../' . $role);
        ob_start();
        try {
            require $path . '.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
            chdir($previous);
            if ($connection->inTransaction()) $connection->rollBack();
            if ($fixtureId !== null) {
                $connection->prepare('DELETE FROM appointments WHERE id=? AND appointment_date=?')
                    ->execute([$fixtureId, $post['appointment_date']]);
            }
            session_destroy();
        }
        self::assertTrue(str_contains($html, $expected), 'Missing page-specific content');
        self::assertFalse(str_contains($html, 'SQLSTATE') || str_contains($html, 'Fatal error'));
        if ($populated && $path === 'notifications') {
            self::assertTrue(str_contains($html, 'Training notice'));
        }
        if ($path === '404') self::assertSame(404, http_response_code());
        if ($role === 'parent' && $path === 'children') {
            self::assertFalse(str_contains($html, 'Synthetic Child Two'));
        }
    }
}
