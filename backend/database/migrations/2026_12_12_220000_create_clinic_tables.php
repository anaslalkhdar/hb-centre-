<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practitioner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('specialty');
            $table->string('calendar_color')->default('#0f766e');
            $table->boolean('is_bookable')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('athletes', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('gender');
            $table->date('birth_date');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->string('sport')->nullable();
            $table->string('level');
            $table->string('club')->nullable();
            $table->text('goal')->nullable();
            $table->string('booking_source');
            $table->longText('medical_history')->nullable();
            $table->longText('current_injury')->nullable();
            $table->longText('clinical_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['last_name', 'first_name']);
            $table->index('phone');
            $table->index('email');
            $table->index('sport');
            $table->index('level');
            $table->index('created_at');
        });

        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('color')->default('#0e7490');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('business_hour_windows', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->unique(['weekday', 'opens_at']);
            $table->index('weekday');
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sessions_included');
            $table->unsignedSmallInteger('validity_days');
            $table->decimal('price_mad', 10, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->restrictOnDelete();
            $table->foreignId('practitioner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('resource_id')->constrained()->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status');
            $table->text('notes')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('starts_at');
            $table->index(['resource_id', 'starts_at']);
            $table->index(['practitioner_id', 'starts_at']);
            $table->index(['athlete_id', 'starts_at']);
            $table->index('status');
        });

        Schema::create('techniques', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('athlete_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_plan_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sessions_total');
            $table->unsignedSmallInteger('sessions_remaining');
            $table->decimal('price_paid_mad', 10, 2);
            $table->date('purchased_at');
            $table->date('expires_at');
            $table->string('status');
            $table->foreignId('sold_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['athlete_id', 'status']);
            $table->index('expires_at');
        });

        Schema::create('care_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('athlete_id')->constrained()->restrictOnDelete();
            $table->foreignId('practitioner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('athlete_package_id')->constrained()->restrictOnDelete();
            $table->foreignId('technique_id')->constrained()->restrictOnDelete();
            $table->string('treated_area');
            $table->unsignedTinyInteger('vas_before');
            $table->unsignedTinyInteger('vas_after');
            $table->longText('notes')->nullable();
            $table->timestampTz('performed_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['athlete_id', 'performed_at']);
            $table->index(['practitioner_id', 'performed_at']);
            $table->index('performed_at');
        });

        Schema::create('package_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_package_id')->constrained()->restrictOnDelete();
            $table->foreignId('care_session_id')->nullable()->constrained()->nullOnDelete();
            $table->smallInteger('delta');
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index('athlete_package_id');
            $table->index('care_session_id');
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['code', 'year']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->restrictOnDelete();
            $table->foreignId('athlete_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_mad', 10, 2);
            $table->string('method');
            $table->timestampTz('paid_at');
            $table->string('receipt_number')->unique();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('paid_at');
            $table->index('athlete_id');
            $table->index(['service_id', 'paid_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('athlete_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->json('attribute_names')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['athlete_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        DB::statement('CREATE UNIQUE INDEX care_sessions_appointment_active_unique ON care_sessions (appointment_id) WHERE appointment_id IS NOT NULL AND deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('package_ledgers');
        Schema::dropIfExists('care_sessions');
        Schema::dropIfExists('athlete_packages');
        Schema::dropIfExists('techniques');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('package_plans');
        Schema::dropIfExists('services');
        Schema::dropIfExists('business_hour_windows');
        Schema::dropIfExists('resources');
        Schema::dropIfExists('athletes');
        Schema::dropIfExists('practitioner_profiles');
    }
};
