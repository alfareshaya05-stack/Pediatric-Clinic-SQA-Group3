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
                yield "$role/$path" => [$role, $path, $expected];
            }
        }
    }

    #[DataProvider('screens')]
    public function testSyntheticScreen(string $role, string $path, string $expected): void
    {
        if (getenv('CLINIC_RENDER_TESTS') !== '1') {
            self::markTestSkipped('Requires a fresh isolated synthetic schema.');
        }
        self::assertSame('127.0.0.1', DB_HOST);
        self::assertSame('pediatric_clinic', DB_NAME);
        session_save_path(sys_get_temp_dir());
        startSession();
        $_SESSION = $role === 'auth' ? [] : [$role . '_id' => 1, $role . '_role' => $role];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['PHP_SELF'] = "/pediatric-clinic/$role/$path.php";
        $_SERVER['REQUEST_URI'] = $_SERVER['PHP_SELF'];
        $_SERVER['HTTP_HOST'] = 'localhost';
        $previous = getcwd();
        chdir(__DIR__ . '/../' . $role);
        ob_start();
        try {
            require $path . '.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
            chdir($previous);
            session_destroy();
        }
        self::assertTrue(str_contains($html, $expected), 'Missing page-specific content');
        self::assertFalse(str_contains($html, 'SQLSTATE') || str_contains($html, 'Fatal error'));
        if ($role === 'parent' && $path === 'children') {
            self::assertFalse(str_contains($html, 'Synthetic Child Two'));
        }
    }
}
