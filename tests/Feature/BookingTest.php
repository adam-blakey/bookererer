<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function details(User $ensemble, array $changes = []): array
    {
        return [
            'name' => 'Summer concert',
            'ensemble' => $ensemble->ID,
            'date' => '2030-07-01',
            'time' => '19:00',
            'date_end' => '2030-07-01',
            'time_end' => '21:30',
            'location' => 'Albert Hall',
            ...$changes,
        ];
    }

    /** Sessions are tied to the login's password hash, so changing user needs a new one. */
    private function switchTo(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $booking = Booking::factory()->create();

        $this->get('/')->assertRedirect('/login');
        $this->get('/bookings/create')->assertRedirect('/login');
        $this->get("/bookings/{$booking->booking_ID}/0/email")->assertRedirect('/login');
        $this->post('/bookings')->assertRedirect('/login');
        $this->post("/bookings/{$booking->booking_ID}/1")->assertRedirect('/login');
    }

    public function test_every_status_is_listed_once_with_its_latest_details(): void
    {
        $admin = User::factory()->administrator()->create();
        foreach (BookingStatus::cases() as $status) {
            Booking::factory()->create(['name' => "Concert {$status->value}", 'status' => $status]);
        }
        Booking::factory()->create(['booking_ID' => 1, 'name' => 'Renamed concert', 'status' => BookingStatus::Submitted]);
        Booking::factory()->create(['name' => 'Deleted concert', 'deleted' => 1]);

        $this->actingAs($admin)->get('/?sort=name&order=ASC')
            ->assertOk()
            ->assertSeeInOrder(['Concert 1', 'Concert 2', 'Concert 3', 'Concert 4', 'Concert 5', 'Renamed concert'])
            ->assertDontSee('Concert 0')
            ->assertDontSee('Deleted concert');
    }

    public function test_previous_dates_are_hidden_unless_asked_for(): void
    {
        $this->travelTo('2030-07-02 12:00');
        Booking::factory()->create(['name' => 'Yesterday', 'datetime' => '2030-07-01 19:00', 'datetime_end' => '2030-07-01 23:59']);
        Booking::factory()->create(['name' => 'This morning', 'datetime' => '2030-07-02 09:00', 'datetime_end' => '2030-07-02 10:00']);
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertSee('This morning')->assertDontSee('Yesterday')->assertSee('value="1" checked', false);
        $this->get('/?hide_past=0')->assertSee(['This morning', 'Yesterday'])->assertDontSee('value="1" checked', false);
    }

    public function test_the_list_has_pages_of_25_that_keep_the_sort_and_filter(): void
    {
        $ensemble = User::factory()->create();
        foreach (range(1, 26) as $number) {
            Booking::factory()->create(['name' => sprintf('Concert %02d', $number), 'booking_ensemble' => $ensemble->ID]);
        }
        $this->actingAs($ensemble);

        $this->get('/?sort=name&order=ASC&hide_past=0')
            ->assertSee(['Concert 01', 'Concert 25'])->assertDontSee('Concert 26')
            ->assertSee(url('/?sort=name&order=ASC&hide_past=0&page=2'));
        $this->get('/?sort=name&order=ASC&hide_past=0&page=2')->assertSee('Concert 26')->assertDontSee('Concert 25');
    }

    public function test_unknown_sorts_are_ignored(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/?sort=password;drop&order=sideways')->assertOk();
        $this->get('/?sort[]=name&order[]=ASC')->assertOk();
    }

    public function test_booking_text_is_escaped(): void
    {
        $booking = Booking::factory()->create(['name' => '<script>alert(1)</script>', 'location' => '"><img src=x>']);
        $this->actingAs(User::factory()->administrator()->create());

        foreach (['/', "/bookings/{$booking->booking_ID}/1", "/bookings/{$booking->booking_ID}/0/email"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<script>alert', false)->assertDontSee('<img src=x>', false);
        }
    }

    public function test_an_ensemble_can_create_a_draft(): void
    {
        $ensemble = User::factory()->create();

        $this->actingAs($ensemble)->get('/bookings/create')->assertOk();
        $this->post('/bookings', $this->details($ensemble))->assertRedirect('/');

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Draft, $booking->status);
        $this->assertSame($ensemble->ID, $booking->updated_by);
        $this->assertSame('Monday, 1st July 2030 at 19:00 — 21:30', $booking->dateRange());
        // 19:00 British Summer Time.
        $this->assertDatabaseHas('bookings', ['datetime' => gmmktime(18, 0, 0, 7, 1, 2030)]);
        $this->assertStringContainsString('dates=20300701T180000Z', $booking->calendarLinks()['Google']);
    }

    public function test_an_ensemble_cannot_book_for_another(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/bookings', $this->details(User::factory()->create()))
            ->assertSessionHasErrors('ensemble');

        $this->assertDatabaseEmpty('bookings');
    }

    public function test_a_booking_must_end_after_it_starts(): void
    {
        $ensemble = User::factory()->create();

        $this->actingAs($ensemble)
            ->post('/bookings', $this->details($ensemble, ['time_end' => '18:00']))
            ->assertSessionHasErrors('time_end');
    }

    public function test_keirons_own_booking_is_confirmed_straight_away(): void
    {
        $keiron = User::factory()->keiron()->create();

        $this->actingAs($keiron)->post('/bookings', $this->details($keiron));
        $this->assertSame(BookingStatus::Confirmed, Booking::sole()->status);

        $this->post('/bookings/1/5')->assertRedirect('/');
        $this->assertSame(BookingStatus::Cancelled, Booking::current()->sole()->status);
    }

    public function test_a_booking_goes_from_draft_to_cancelled(): void
    {
        $keiron = User::factory()->keiron()->create();
        $ensemble = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID]);

        $this->switchTo($ensemble)->get('/bookings/1/1')->assertOk();
        $this->post('/bookings/1/1', $this->details($ensemble))->assertRedirect('/');

        // Accepting changes nothing but the status, whatever is posted.
        $this->switchTo($keiron)->get('/bookings/1/3')->assertOk();
        $this->post('/bookings/1/3', ['name' => 'Changed'])->assertRedirect('/');
        $this->assertSame('Summer concert', Booking::current()->sole()->name);

        // The dates are fixed once accepted.
        $this->switchTo($ensemble)->get('/bookings/1/4')->assertOk();
        $this->post('/bookings/1/4', $this->details($ensemble, ['name' => 'Final name', 'time' => '18:30', 'date' => '2031-01-01']));
        $confirmed = Booking::current()->sole();
        $this->assertSame('Final name', $confirmed->name);
        $this->assertSame('2030-07-01 18:30', $confirmed->datetime->format('Y-m-d H:i'));

        $this->post('/bookings/1/5')->assertRedirect('/');
        $this->assertSame([0, 1, 3, 4, 5], Booking::orderBy('status')->toBase()->pluck('status')->map(intval(...))->all());
    }

    /** @return array<string, array{string, BookingStatus, BookingStatus}> */
    public static function forbiddenMoves(): array
    {
        return [
            'an ensemble accepts its own booking' => ['owner', BookingStatus::Submitted, BookingStatus::Accepted],
            'an ensemble declines its own booking' => ['owner', BookingStatus::Submitted, BookingStatus::Rejected],
            'an ensemble skips approval' => ['owner', BookingStatus::Draft, BookingStatus::Confirmed],
            'an ensemble reopens a declined booking' => ['owner', BookingStatus::Rejected, BookingStatus::Accepted],
            'another ensemble submits it' => ['other', BookingStatus::Draft, BookingStatus::Submitted],
            'another ensemble cancels it' => ['other', BookingStatus::Confirmed, BookingStatus::Cancelled],
            'Keiron confirms for an ensemble' => ['keiron', BookingStatus::Accepted, BookingStatus::Confirmed],
            'an administrator skips approval' => ['administrator', BookingStatus::Draft, BookingStatus::Accepted],
        ];
    }

    #[DataProvider('forbiddenMoves')]
    public function test_forbidden_moves(string $who, BookingStatus $from, BookingStatus $to): void
    {
        $owner = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $owner->ID, 'status' => $from]);

        $this->actingAs(match ($who) {
            'owner' => $owner,
            'other' => User::factory()->create(),
            'keiron' => User::factory()->keiron()->create(),
            'administrator' => User::factory()->administrator()->create(),
        });

        $this->get("/bookings/1/{$to->value}")->assertForbidden();
        $this->post("/bookings/1/{$to->value}", $this->details($owner))->assertForbidden();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_an_administrator_can_move_any_booking_and_a_disabled_login_none(): void
    {
        $disabled = User::factory()->create(['user_level' => 0]);
        Booking::factory()->create(['booking_ensemble' => $disabled->ID, 'status' => BookingStatus::Accepted]);

        $this->actingAs($disabled)->post('/bookings', $this->details($disabled))->assertForbidden();
        $this->post('/bookings/1/4', $this->details($disabled))->assertForbidden();

        $this->switchTo(User::factory()->administrator()->create())->post('/bookings/1/4', $this->details($disabled))->assertRedirect('/');
        $this->assertSame(BookingStatus::Confirmed, Booking::current()->sole()->status);
    }

    public function test_sending_a_change_twice_saves_it_once(): void
    {
        $ensemble = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, 'status' => BookingStatus::Confirmed]);
        $this->actingAs($ensemble);

        $this->post('/bookings/1/5')->assertRedirect('/')->assertSessionHas('success');
        $this->post('/bookings/1/5')->assertRedirect('/')->assertSessionHas('error');
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_acting_on_an_out_of_date_page_explains_what_happened(): void
    {
        Booking::factory()->create(['status' => BookingStatus::Accepted]);
        $this->actingAs(User::factory()->keiron()->create());

        $this->get('/bookings/1/2')->assertRedirect('/')->assertSessionHas('error');
        $this->post('/bookings/1/2')->assertRedirect('/')->assertSessionHas('error');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_keiron_submitting_his_own_draft_twice_confirms_it_once(): void
    {
        $keiron = User::factory()->keiron()->create();
        Booking::factory()->create(['booking_ensemble' => $keiron->ID]);
        $this->actingAs($keiron);

        $this->post('/bookings/1/1', $this->details($keiron))->assertRedirect('/')->assertSessionHas('success');
        $this->post('/bookings/1/1', $this->details($keiron))->assertRedirect('/')->assertSessionHas('error');
        $this->assertDatabaseCount('bookings', 2);
        $this->assertSame(BookingStatus::Confirmed, Booking::current()->sole()->status);
    }

    public function test_keiron_can_create_a_draft_for_an_ensemble(): void
    {
        $ensemble = User::factory()->create();

        $this->actingAs(User::factory()->keiron()->create())->post('/bookings', $this->details($ensemble))->assertRedirect('/');

        $booking = Booking::sole();
        $this->assertSame(BookingStatus::Draft, $booking->status);
        $this->assertSame($ensemble->ID, $booking->booking_ensemble);
    }

    public function test_the_list_only_offers_the_actions_a_user_may_take(): void
    {
        $owner = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $owner->ID, 'status' => BookingStatus::Submitted]);
        Booking::factory()->create(['booking_ensemble' => $owner->ID, 'status' => BookingStatus::Accepted]);
        [$accept, $decline, $confirm] = [url('/bookings/1/3'), url('/bookings/1/2'), url('/bookings/2/4')];

        $this->switchTo($owner)->get('/')->assertDontSee($accept)->assertDontSee($decline)->assertSee($confirm);
        $this->switchTo(User::factory()->create())->get('/')->assertDontSee($accept)->assertDontSee($decline)->assertDontSee($confirm);
        $this->switchTo(User::factory()->keiron()->create())->get('/')->assertSee($accept)->assertSee($decline)->assertDontSee($confirm);
        $this->switchTo(User::factory()->administrator()->create())->get('/')->assertSee([$accept, $decline, $confirm]);
    }

    public function test_the_latest_dates_are_listed_first(): void
    {
        Booking::factory()->create(['name' => 'Sooner', 'datetime' => '2030-01-01 10:00']);
        Booking::factory()->create(['name' => 'Later', 'datetime' => '2030-02-01 10:00']);

        $this->actingAs(User::factory()->create())->get('/')->assertSeeInOrder(['Later', 'Sooner']);
    }

    public function test_the_final_times_must_also_be_in_order(): void
    {
        $ensemble = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, 'status' => BookingStatus::Accepted]);

        $this->actingAs($ensemble)
            ->post('/bookings/1/4', $this->details($ensemble, ['time' => '20:00', 'time_end' => '19:00']))
            ->assertSessionHasErrors('time_end');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_unknown_bookings_and_statuses_are_not_found(): void
    {
        Booking::factory()->create();
        Booking::factory()->create(['deleted' => 1]);
        $this->actingAs(User::factory()->administrator()->create());

        foreach (['/bookings/1/6', '/bookings/2/1', '/bookings/3/1', '/bookings/x/1', '/bookings/1/3/email'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_a_deleted_change_falls_back_to_the_one_before(): void
    {
        Booking::factory()->create(['name' => 'Kept']);
        Booking::factory()->create(['booking_ID' => 1, 'name' => 'Removed', 'status' => BookingStatus::Submitted, 'deleted' => 1]);

        $this->actingAs(User::factory()->create())->get('/')->assertSee('Kept')->assertDontSee('Removed');
    }

    public function test_date_ranges_are_readable(): void
    {
        $range = fn (string $start, string $end) => (new Booking(['datetime' => $start, 'datetime_end' => $end]))->dateRange();

        $this->assertSame('Tuesday, 1st January 2030 at 10:00', $range('2030-01-01 10:00', '2030-01-01 10:00'));
        $this->assertSame('Tuesday, 1st January 2030 at 10:00 — 12:30', $range('2030-01-01 10:00', '2030-01-01 12:30'));
        $this->assertSame(
            'Monday, 31st December 2029 at 22:00 — Tuesday, 1st January 2030 at 01:00',
            $range('2029-12-31 22:00', '2030-01-01 01:00'),
        );
    }

    public function test_the_calendar_file_escapes_text_and_uses_utc(): void
    {
        $booking = Booking::factory()->create([
            'name' => "Strings, brass; wind\nEND:VEVENT",
            'datetime' => '2030-07-01 19:00',
            'datetime_end' => '2030-07-01 21:00',
        ]);

        $lines = explode("\r\n", rawurldecode($booking->calendarLinks()['ICS']));

        $this->assertContains('SUMMARY:Strings\, brass\; wind END:VEVENT', $lines);
        $this->assertContains('DTSTART:20300701T180000Z', $lines);
        $this->assertContains('DTEND:20300701T200000Z', $lines);
    }

    public function test_a_change_made_by_someone_else_during_a_save_is_kept(): void
    {
        $ensemble = User::factory()->create();
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, 'status' => BookingStatus::Accepted]);
        // Runs between the permission check and the save.
        Gate::after(function () use ($ensemble) {
            Booking::factory()->create(['booking_ID' => 1, 'booking_ensemble' => $ensemble->ID, 'status' => BookingStatus::Cancelled, 'name' => 'Theirs']);
        });

        $this->actingAs($ensemble)->post('/bookings/1/4', $this->details($ensemble))->assertRedirect('/')->assertSessionHas('error');

        $this->assertDatabaseCount('bookings', 2);
        $this->assertSame('Theirs', Booking::current()->sole()->name);
    }

    public function test_mistyped_years_are_refused(): void
    {
        $ensemble = User::factory()->create();

        foreach (['0203-07-01', '2226-07-01'] as $date) {
            $this->actingAs($ensemble)
                ->post('/bookings', $this->details($ensemble, ['date' => $date, 'date_end' => $date]))
                ->assertSessionHasErrors(['date', 'date_end']);
        }
    }

    public function test_every_clash_must_be_agreed_to(): void
    {
        $ensemble = User::factory()->create();
        foreach (['First clash', 'Second clash'] as $name) {
            Booking::factory()->create(['name' => $name, 'datetime' => '2030-07-01 09:00', 'datetime_end' => '2030-07-01 10:00']);
        }

        $this->actingAs($ensemble)->from('/bookings/create')->post('/bookings', $this->details($ensemble))->assertRedirect('/bookings/create');
        $this->get('/bookings/create')->assertSee(['First clash', 'Second clash', 'Summer concert']);

        $this->post('/bookings', $this->details($ensemble, ['clash_agreed' => ['1']]))->assertSessionHas('clashes');
        $this->assertDatabaseCount('bookings', 2);

        // Sent twice, as by a double-click: the second one clashes with the first.
        $agreed = $this->details($ensemble, ['clash_agreed' => ['1', '2']]);
        $this->post('/bookings', $agreed)->assertRedirect('/');
        $this->post('/bookings', $agreed)->assertSessionHas('clashes');
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_cancelled_bookings_and_other_days_do_not_clash(): void
    {
        $ensemble = User::factory()->create();
        Booking::factory()->create(['datetime' => '2030-07-01 09:00', 'datetime_end' => '2030-07-01 10:00', 'status' => BookingStatus::Cancelled]);
        Booking::factory()->create(['datetime' => '2030-06-30 09:00', 'datetime_end' => '2030-06-30 23:59']);
        Booking::factory()->create(['datetime' => '2030-07-02 00:00', 'datetime_end' => '2030-07-02 10:00']);

        $this->actingAs($ensemble)->post('/bookings', $this->details($ensemble))->assertSessionMissing('clashes');
        $this->assertDatabaseCount('bookings', 4);
    }

    public function test_a_booking_inside_a_longer_one_clashes(): void
    {
        $ensemble = User::factory()->create();
        Booking::factory()->create(['datetime' => '2030-06-28 09:00', 'datetime_end' => '2030-07-04 10:00']);

        $this->actingAs($ensemble)->post('/bookings', $this->details($ensemble))->assertSessionHas('clashes');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_a_booking_does_not_clash_with_itself_or_a_deleted_one(): void
    {
        $ensemble = User::factory()->create();
        $times = ['datetime' => '2030-07-01 19:00', 'datetime_end' => '2030-07-01 21:30'];
        Booking::factory()->create(['booking_ensemble' => $ensemble->ID, ...$times]);
        Booking::factory()->create(['deleted' => 1, ...$times]);

        $this->actingAs($ensemble)->post('/bookings/1/1', $this->details($ensemble))->assertSessionMissing('clashes');
        $this->assertSame(BookingStatus::Submitted, Booking::current()->sole()->status);
    }

    public function test_the_old_apps_links_still_work(): void
    {
        Booking::factory()->create(['name' => 'Old concert', 'status' => BookingStatus::Submitted]);

        $this->get('/book.php')->assertRedirect('/');
        $this->actingAs(User::factory()->create())->followingRedirects()
            ->get('/view-email.php?id=1&status=1')
            ->assertOk()->assertSee('Old concert');
    }
}
