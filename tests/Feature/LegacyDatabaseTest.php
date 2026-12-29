<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrating_and_rolling_back_keep_the_old_apps_data(): void
    {
        // Encoded once, twice and three times.
        $ensemble = User::factory()->create(['name' => 'Brass &amp; Wind']);
        Booking::factory()->create(['name' => 'Keiron&#039;s &quot;gig&quot; &amp;lt;', 'location' => 'St John&amp;amp;#039;s', 'booking_ensemble' => $ensemble->ID]);

        $this->artisan('migrate:rollback')->assertSuccessful();
        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame('Keiron\'s "gig" <', Booking::sole()->name);
        $this->assertSame("St John's", Booking::sole()->location);
        $this->assertSame('Brass & Wind', User::sole()->name);
    }
}
