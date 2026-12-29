<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_use_the_settings_page(): void
    {
        $this->get('/settings')->assertRedirect('/login');

        foreach ([User::factory()->create(), User::factory()->keiron()->create()] as $user) {
            $this->flushSession();
            $this->actingAs($user)->get('/')->assertDontSee(route('settings'));
            $this->get('/settings')->assertForbidden();
            $this->post('/settings/test-email', ['email' => 'a@example.com'])->assertForbidden();
        }

        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_an_administrator_can_send_a_test_email(): void
    {
        $admin = User::factory()->administrator()->create(['email' => 'first@example.com, second@example.com']);

        $this->actingAs($admin)->get('/')->assertSee(route('settings'));
        $this->get('/settings')->assertOk()->assertSee('value="first@example.com"', false);
        $this->post('/settings/test-email', ['email' => 'not an address'])->assertSessionHasErrors('email');
        $this->post('/settings/test-email', ['email' => 'to@example.com'])->assertSessionHas('success');

        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole();
        $this->assertSame('to@example.com', $message->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_a_failed_test_email_shows_why(): void
    {
        $this->app['events']->listen(MessageSending::class, fn () => throw new RuntimeException('Connection refused'));

        $this->actingAs(User::factory()->administrator()->create())
            ->post('/settings/test-email', ['email' => 'to@example.com'])
            ->assertSessionHas('error', 'The test email could not be sent: Connection refused');
    }
}
