<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The live database already has logins and bookings from the old app: they are used as they are.
        if (! Schema::hasTable('logins')) {
            Schema::create('logins', function (Blueprint $table) {
                $table->increments('ID');
                $table->string('name');
                $table->string('username')->unique();
                $table->text('email');
                $table->string('password');
                $table->string('logo')->default('');
                $table->unsignedTinyInteger('user_level')->default(1);
                $table->boolean('is_ensemble')->default(false);
            });
        }

        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->unsignedInteger('booking_ID');
                $table->unsignedTinyInteger('status');
                $table->string('name');
                $table->unsignedInteger('booking_ensemble');
                $table->unsignedBigInteger('datetime');
                $table->unsignedBigInteger('datetime_end');
                $table->string('location');
                $table->unsignedBigInteger('updated_datetime');
                $table->unsignedInteger('updated_by');
                $table->boolean('deleted')->default(false);
                $table->boolean('emails_sent')->default(false);
                $table->primary(['booking_ID', 'status']);
            });
        }

        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // logins and bookings may be the old app's, so they are never dropped.
        Schema::dropIfExists('password_resets');
    }
};
