<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private function configure(?string $password, string $email = 'admin@example.ma'): void
    {
        config(['site.admin' => ['name' => 'Admin Test', 'email' => $email, 'password' => $password]]);
    }

    public function test_it_creates_the_admin_with_the_configured_password(): void
    {
        $this->configure('motdepasse-solide');

        $this->seed(AdminSeeder::class);

        $user = User::where('email', 'admin@example.ma')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('motdepasse-solide', $user->password));
        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'motdepasse-solide'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_without_a_password_one_is_generated(): void
    {
        $this->configure(null);

        $this->artisan('db:seed', ['--class' => AdminSeeder::class])
            ->expectsOutputToContain('Mot de passe généré')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'admin@example.ma')->value('is_admin'));
    }

    public function test_running_it_again_never_resets_an_existing_password(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.ma', 'password' => 'ancien-mot-de-passe', 'is_admin' => false]);
        $this->configure('nouveau-mot-de-passe');

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $user->refresh();
        $this->assertTrue($user->is_admin, 'Le compte existant reçoit l’accès au back office.');
        $this->assertTrue(Hash::check('ancien-mot-de-passe', $user->password), 'Son mot de passe est inchangé.');
        $this->assertSame(1, User::count());
    }

    public function test_it_refuses_a_weak_password(): void
    {
        $this->configure('court');

        $this->expectException(RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_database_seeder_creates_only_the_admin(): void
    {
        $this->configure('motdepasse-solide');

        $this->seed();

        $this->assertSame(['admin@example.ma'], User::pluck('email')->all());
    }
}
