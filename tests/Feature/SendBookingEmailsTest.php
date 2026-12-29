<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Mail\BookingUpdated;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /** @return array<string, array{BookingStatus, string}> */
    public static function recipients(): array
    {
        return [
            'draft' => [BookingStatus::Draft, 'ensemble'],
            'submitted' => [BookingStatus::Submitted, 'keiron'],
            'rejected' => [BookingStatus::Rejected, 'keiron'],
            'accepted' => [BookingStatus::Accepted, 'ensemble'],
            'confirmed' => [BookingStatus::Confirmed, 'keiron'],
            'cancelled' => [BookingStatus::Cancelled, 'keiron'],
        ];
    }

    #[DataProvider('recipients')]
    public function test_who_each_status_is_addressed_to(BookingStatus $status, string $to): void
    {
        Mail::fake();
        User::factory()->keiron()->create(['email' => 'keiron@example.com']);
        $ensemble = User::factory()->create(['email' => 'ensemble@example.com']);
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, 'status' => $status]);

        $this->artisan('bookings:send-emails')->assertSuccessful();

        $cc = $to === 'keiron' ? 'ensemble' : 'keiron';
        Mail::assertSent(BookingUpdated::class, fn ($mail) => $mail->hasTo("{$to}@example.com") && $mail->hasCc("{$cc}@example.com"));
    }

    public function test_keiron_is_not_copied_in_on_his_own_booking(): void
    {
        Mail::fake();
        $keiron = User::factory()->keiron()->create(['email' => 'keiron@example.com']);
        Booking::factory()->create(['booking_ensemble' => $keiron->ID, 'status' => BookingStatus::Confirmed]);

        $this->artisan('bookings:send-emails')->assertSuccessful();

        Mail::assertSent(BookingUpdated::class, fn ($mail) => $mail->hasTo('keiron@example.com') && $mail->cc === []);
    }

    public function test_a_booking_whose_ensemble_was_deleted_still_reaches_keiron(): void
    {
        Mail::fake();
        User::factory()->keiron()->create(['email' => 'keiron@example.com']);
        Booking::factory()->create(['booking_ensemble' => 999]);

        $this->artisan('bookings:send-emails')->assertSuccessful();

        Mail::assertSent(BookingUpdated::class, fn ($mail) => $mail->hasCc('keiron@example.com'));
    }

    public function test_names_are_not_formatted_as_markdown(): void
    {
        $ensemble = User::factory()->create(['name' => "O'Brien *Brass* & Wind"]);

        (new BookingUpdated(Booking::factory()->create(['booking_ensemble' => $ensemble->ID])))
            ->assertSeeInHtml("ACTION: O'Brien *Brass* &amp; Wind to submit booking", false)
            ->assertSeeInText("ACTION: O'Brien *Brass* & Wind to submit booking");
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
