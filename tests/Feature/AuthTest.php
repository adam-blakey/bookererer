<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_login_made_by_the_old_app_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['username' => 'nswo']);
        DB::table('logins')->update(['password' => password_hash('old secret', PASSWORD_BCRYPT, ['cost' => 10])]);

        $this->get('/login')->assertOk();
        $this->post('/login', ['username' => 'nswo', 'password' => 'old secret'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_bad_logins_are_refused(): void
    {
        User::factory()->create(['username' => 'nswo']);

        foreach ([['nswo', 'wrong'], ['nobody', 'password'], ["' OR '1'='1", "' OR '1'='1"]] as [$username, $password]) {
            $this->post('/login', compact('username', 'password'))->assertSessionHasErrors(['username' => __('auth.failed')]);
        }

        // Not every login in the old database has a password yet.
        foreach (['', 'plain text'] as $stored) {
            DB::table('logins')->update(['password' => $stored]);
            $this->post('/login', ['username' => 'nswo', 'password' => 'plain text'])->assertSessionHasErrors('username');
        }

        $this->assertGuest();
    }

    public function test_logging_in_changes_the_session_and_returns_to_the_page_asked_for(): void
    {
        User::factory()->create(['username' => 'nswo']);
        $this->get('/bookings/create')->assertRedirect('/login');
        $before = session()->getId();

        $this->post('/login', ['username' => 'nswo', 'password' => 'password'])->assertRedirect('/bookings/create');

        $this->assertNotSame($before, session()->getId());
    }

    public function test_a_changed_password_logs_out_other_sessions(): void
    {
        $user = User::factory()->create(['username' => 'nswo']);
        $this->post('/login', ['username' => 'nswo', 'password' => 'password']);
        $this->get('/')->assertOk();

        $user->forceFill(['password' => 'changed elsewhere'])->save();
        Auth::forgetGuards();

        $this->get('/')->assertRedirect('/login');
    }

    public function test_repeated_logins_are_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['username' => 'nswo', 'password' => 'wrong'])->assertRedirect();
        }

        $this->post('/login', ['username' => 'nswo', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_a_password_can_be_reset_once_from_the_emailed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['username' => 'nswo', 'email' => 'one@example.com, two@example.com']);

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['username' => 'nswo'])->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, function (ResetPassword $notification) use ($user, &$token) {
            $token = $notification->token;

            return $user->routeNotificationForMail() === ['one@example.com', 'two@example.com']
                && $notification->toMail($user)->actionUrl === url("/reset-password/{$token}?username=nswo");
        });

        $this->travel(23)->hours();
        $this->get("/reset-password/{$token}?username=nswo")->assertOk()->assertSee('nswo');
        $reset = ['token' => $token, 'username' => 'nswo', 'password' => 'new & secret', 'password_confirmation' => 'new & secret'];
        $this->post('/reset-password', $reset)->assertRedirect('/login');
        $this->post('/reset-password', $reset)->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'nswo', 'password' => 'new & secret'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_bad_resets_are_refused(): void
    {
        $user = User::factory()->create(['username' => 'nswo']);
        $other = User::factory()->create(['username' => 'other']);
        $token = Password::createToken($user);
        $reset = fn (array $changes) => $this->post('/reset-password', [
            'token' => $token, 'username' => 'nswo', 'password' => 'new secret', 'password_confirmation' => 'new secret', ...$changes,
        ]);

        $reset(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $reset(['password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $reset(['token' => 'wrong'])->assertSessionHasErrors('username');
        $reset(['username' => 'other'])->assertSessionHasErrors('username');
        $this->travel(24 * 60 + 1)->minutes();
        $reset([])->assertSessionHasErrors('username');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_asking_for_a_reset_does_not_reveal_whether_a_username_exists(): void
    {
        User::factory()->create(['username' => 'nswo']);
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        foreach (['nswo', 'nobody'] as $username) {
            $this->post('/forgot-password', compact('username'))->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');
        }
    }
}
