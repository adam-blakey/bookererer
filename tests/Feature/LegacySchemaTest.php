<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacySchemaTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * The old schema is not in the repository: this is what the old app's queries suggest, with a row ID and no unique keys.
     */
    public function test_the_app_runs_on_tables_shaped_like_the_old_apps(): void
    {
        Schema::drop('bookings');
        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('ID');
            $table->integer('booking_ID');
            $table->text('name');
            $table->integer('status');
            $table->integer('booking_ensemble');
            $table->integer('datetime');
            $table->integer('datetime_end');
            $table->text('location');
            $table->integer('updated_datetime');
            $table->integer('updated_by');
            $table->tinyInteger('deleted');
            $table->tinyInteger('emails_sent')->default(0);
        });
        $ensemble = User::factory()->create();
        Booking::factory()->create(['booking_ID' => 7, 'booking_ensemble' => $ensemble->ID]);

        $this->actingAs($ensemble)->get('/')->assertOk();
        $this->post('/bookings', [
            'name' => 'New concert', 'ensemble' => $ensemble->ID, 'location' => 'Town Hall',
            'date' => '2037-12-31', 'time' => '19:00', 'date_end' => '2037-12-31', 'time_end' => '21:00',
        ])->assertSessionHas('success');
        $this->post('/bookings/7/1', [
            'name' => 'Old concert', 'ensemble' => $ensemble->ID, 'location' => 'Albert Hall',
            'date' => '2030-07-01', 'time' => '19:00', 'date_end' => '2030-07-01', 'time_end' => '21:00',
        ])->assertSessionHas('success');
        $this->artisan('bookings:send-emails')->assertSuccessful();

        $this->assertSame(
            [7 => BookingStatus::Submitted, 8 => BookingStatus::Draft],
            Booking::current()->orderBy('booking_ID')->pluck('status', 'booking_ID')->all(),
        );
        $this->assertDatabaseMissing('bookings', ['emails_sent' => 0]);
    }
}
