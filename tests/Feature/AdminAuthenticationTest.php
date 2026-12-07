<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'owner@example.test'): Admin
    {
        return Admin::create([
            'name' => 'Owner BLOOMÉ',
            'email' => $email,
            'password' => 'admin-access-password-2026',
        ]);
    }

    private function makeCustomer(string $email = 'customer@example.test'): User
    {
        return User::create([
            'name' => 'Pelanggan BLOOMÉ',
            'email' => $email,
            'phone' => '08123456789',
            'address' => 'Jl. Mawar No. 1',
            'password' => 'customer-password-2026',
        ]);
    }

    public function test_admin_can_login_access_dashboard_and_logout(): void
    {
        $admin = $this->makeAdmin();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
        $this->get(route('admin.login'))
            ->assertRedirect(route('login'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan akun pelanggan atau admin.');

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'admin-access-password-2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard BLOOMÉ')
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.chat.index'), false);

        $this->post(route('admin.logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('info');

        $this->assertGuest('admin');
        $this->assertGuest('web');
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'admin-access-password-2026',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_customer_login_cannot_access_admin_dashboard(): void
    {
        $customer = $this->makeCustomer();

        $this->post(route('login.submit'), [
            'email' => $customer->email,
            'password' => 'customer-password-2026',
        ])->assertRedirect(route('chat.index'));

        $this->assertAuthenticatedAs($customer, 'web');
        $this->assertGuest('admin');
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_login_still_works_with_its_own_guard(): void
    {
        $customer = $this->makeCustomer();

        $this->post(route('login.submit'), [
            'email' => $customer->email,
            'password' => 'customer-password-2026',
        ])->assertRedirect(route('chat.index'));
        $this->assertAuthenticatedAs($customer, 'web');
        $this->assertGuest('admin');

        $this->post(route('logout'))
            ->assertRedirect(route('home'));
        $this->assertGuest('web');

        $this->post(route('login.submit'), [
            'email' => $customer->email,
            'password' => 'customer-password-2026',
        ])->assertRedirect(route('chat.index'));
        $this->assertAuthenticatedAs($customer, 'web');
    }

    public function test_shared_login_switches_guards_without_leaving_both_authenticated(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeCustomer();

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'admin-access-password-2026',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');

        $this->post(route('login.submit'), [
            'email' => $customer->email,
            'password' => 'customer-password-2026',
        ])->assertRedirect(route('chat.index'));
        $this->assertAuthenticatedAs($customer, 'web');
        $this->assertGuest('admin');

        $this->post(route('login.submit'), [
            'email' => $admin->email,
            'password' => 'admin-access-password-2026',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_customer_login_does_not_redirect_to_an_intended_admin_url(): void
    {
        $customer = $this->makeCustomer();

        $this->get(route('admin.products.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email' => $customer->email,
            'password' => 'customer-password-2026',
        ])->assertRedirect(route('chat.index'));
    }

    public function test_admin_seeder_creates_an_account_once_without_resetting_existing_passwords(): void
    {
        $keys = ['ADMIN_DEFAULT_EMAIL', 'ADMIN_DEFAULT_PASSWORD', 'BLOOME_OWNER_NAME'];
        $previous = [];
        foreach ($keys as $key) {
            $previous[$key] = [
                'process' => getenv($key),
                'env_exists' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'server_exists' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
            ];
        }

        try {
            $this->setEnvironment('ADMIN_DEFAULT_EMAIL', 'seeded-owner@example.test');
            $this->setEnvironment('ADMIN_DEFAULT_PASSWORD', 'First-admin-password-2026!');
            $this->setEnvironment('BLOOME_OWNER_NAME', 'Owner Seed');

            (new AdminSeeder())->run();

            $admin = Admin::where('email', 'seeded-owner@example.test')->firstOrFail();
            $passwordHash = $admin->password;
            $this->assertSame('Owner Seed', $admin->name);
            $this->assertTrue(Hash::check('First-admin-password-2026!', $passwordHash));

            $this->setEnvironment('ADMIN_DEFAULT_PASSWORD', 'Replacement-password-2026!');
            (new AdminSeeder())->run();

            $this->assertSame($passwordHash, $admin->fresh()->password);
            $this->assertTrue(Hash::check('First-admin-password-2026!', $admin->fresh()->password));
        } finally {
            foreach ($previous as $key => $values) {
                if ($values['process'] === false) {
                    putenv($key);
                } else {
                    putenv($key . '=' . $values['process']);
                }

                if ($values['env_exists']) {
                    $_ENV[$key] = $values['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($values['server_exists']) {
                    $_SERVER[$key] = $values['server'];
                } else {
                    unset($_SERVER[$key]);
                }
            }
        }
    }

    private function setEnvironment(string $key, string $value): void
    {
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
