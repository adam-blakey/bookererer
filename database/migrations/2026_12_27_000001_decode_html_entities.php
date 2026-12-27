<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The old app stored the output of htmlspecialchars(). Blade escapes on output, so store the plain text.
     */
    public function up(): void
    {
        // &amp; goes last, so that text such as "&amp;lt;" is only decoded once.
        $entities = ['&lt;' => '<', '&gt;' => '>', '&quot;' => '"', '&#039;' => "'", '&amp;' => '&'];

        foreach ([['bookings', 'name'], ['bookings', 'location'], ['logins', 'name']] as [$table, $column]) {
            foreach ($entities as $entity => $character) {
                DB::update("update {$table} set {$column} = replace({$column}, ?, ?)", [$entity, $character]);
            }
        }
    }
};
