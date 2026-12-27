<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Mail\BookingUpdated;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class SendBookingEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_change_is_emailed_once_to_whoever_acts_next(): void
    {
        Mail::fake();
        User::factory()->keiron()->create(['email' => 'keiron@example.com']);
        $ensemble = User::factory()->create(['email' => 'one@example.com,two@example.com']);
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID]);
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, 'booking_ID' => 1, 'status' => BookingStatus::Submitted]);

        $this->artisan('bookings:send-emails')->assertSuccessful();
        $this->artisan('bookings:send-emails')->assertSuccessful();

        Mail::assertSentCount(2);
        Mail::assertSent(BookingUpdated::class, fn ($mail) => $mail->booking->status === BookingStatus::Draft
            && $mail->hasTo('one@example.com') && $mail->hasTo('two@example.com') && $mail->hasCc('keiron@example.com'));
        Mail::assertSent(BookingUpdated::class, fn ($mail) => $mail->booking->status === BookingStatus::Submitted
            && $mail->hasTo('keiron@example.com') && $mail->hasCc('one@example.com') && $mail->hasCc('two@example.com'));
    }

    public function test_the_plain_text_email_is_readable(): void
    {
        $booking = Booking::factory()->create(['name' => "Bob's gig", 'location' => 'Town Hall']);

        (new BookingUpdated($booking))->assertSeeInOrderInText(["Title: Bob's gig", 'Location: Town Hall']);
    }

    public function test_a_failed_email_is_tried_again_and_does_not_stop_the_others(): void
    {
        User::factory()->keiron()->create();
        Booking::factory()->create(['name' => 'Fails']);
        Booking::factory()->create(['name' => 'Works']);
        $this->app['events']->listen(MessageSending::class, function ($event) {
            throw_if(str_contains($event->message->getSubject(), 'Fails'), RuntimeException::class);
        });

        $this->artisan('bookings:send-emails')->assertFailed();

        $this->assertDatabaseHas('bookings', ['name' => 'Fails', 'emails_sent' => 0]);
        $this->assertDatabaseHas('bookings', ['name' => 'Works', 'emails_sent' => 1]);
    }
}
