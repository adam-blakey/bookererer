<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Text the old app encoded more than once, such as "&amp;#039;", or that was imported after the first
     * migration, still showed its entities.
     */
    public function up(): void
    {
        $entities = ['&lt;' => '<', '&gt;' => '>', '&quot;' => '"', '&#039;' => "'", '&#39;' => "'", '&apos;' => "'", '&amp;' => '&'];

        foreach ([['bookings', 'name'], ['bookings', 'location'], ['logins', 'name']] as [$table, $column]) {
            // Each pass undoes one encoding; a booking has at most five revisions.
            for ($pass = 0; $pass < 6; $pass++) {
                foreach ($entities as $entity => $character) {
                    DB::update("update {$table} set {$column} = replace({$column}, ?, ?)", [$entity, $character]);
                }
            }
        }
    }
};
