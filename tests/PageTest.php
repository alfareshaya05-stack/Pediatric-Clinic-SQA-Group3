<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class PageTest extends TestCase
{
    public static function screens(): iterable
    {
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
                yield "$role/$path" => [$role, $path, $expected, false];
                if (in_array($role, ['parent','doctor','admin'], true)) {
                    yield "populated $role/$path" => [$role, $path, $expected, true];
                }
            }
        }
    }

    #[DataProvider('screens')]
    public function testSyntheticScreen(string $role, string $path, string $expected, bool $populated): void
    {
        if (getenv('CLINIC_RENDER_TESTS') !== '1') {
            self::markTestSkipped('Requires a fresh isolated synthetic schema.');
        }
        self::assertSame('127.0.0.1', DB_HOST);
        self::assertSame('pediatric_clinic', DB_NAME);
        session_save_path(sys_get_temp_dir());
        startSession();
        $_SESSION = in_array($role, ['auth','.'], true) ? [] : [$role . '_id' => 1, $role . '_role' => $role];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['PHP_SELF'] = "/pediatric-clinic/$role/$path.php";
        $_SERVER['REQUEST_URI'] = $_SERVER['PHP_SELF'];
        $_SERVER['HTTP_HOST'] = 'localhost';
        // Each case runs in its own PHP process. Roll back populated views on exit.
        $connection = getDB();
        if ($populated) {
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
