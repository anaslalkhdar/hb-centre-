<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        foreach ([
            'appointments_no_resource_overlap' => 'resource_id',
            'appointments_no_practitioner_overlap' => 'practitioner_id',
            'appointments_no_athlete_overlap' => 'athlete_id',
        ] as $name => $column) {
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT {$name} EXCLUDE USING gist ({$column} WITH =, tstzrange(starts_at, ends_at, '[)') WITH &&) WHERE (status <> 'cancelled' AND deleted_at IS NULL)");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([
            'appointments_no_resource_overlap',
            'appointments_no_practitioner_overlap',
            'appointments_no_athlete_overlap',
        ] as $name) {
            DB::statement("ALTER TABLE appointments DROP CONSTRAINT IF EXISTS {$name}");
        }
    }
};
