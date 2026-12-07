<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('mmsi', 20)->unique();
            $table->string('imo', 20)->nullable()->index();
            $table->string('name', 150)->index();
            $table->string('callsign', 30)->nullable();
            $table->string('vessel_type', 80)->default('Cargo Ship')->index();
            $table->unsignedSmallInteger('ais_type_code')->nullable();
            $table->string('flag_country', 100)->nullable();
            $table->string('flag_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('speed_knots', 6, 2)->nullable();
            $table->decimal('course', 6, 2)->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->string('nav_status', 60)->nullable();
            $table->unsignedTinyInteger('ais_nav_status_code')->nullable();
            $table->string('origin_port', 150)->nullable();
            $table->string('destination_port', 150)->nullable()->index();
            $table->string('destination_locode', 20)->nullable();
            $table->dateTime('eta')->nullable();
            $table->decimal('draught', 5, 2)->nullable();
            $table->unsignedSmallInteger('length')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->string('region', 80)->nullable()->index();
            $table->enum('data_source', ['live_ais', 'historical', 'demonstration'])->default('live_ais')->index();
            $table->string('ais_provider', 40)->nullable();
            $table->dateTime('last_ais_at')->nullable()->index();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['vessel_type', 'region']);
            $table->index(['data_source', 'last_ais_at']);
        });

        Schema::create('vessel_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_knots', 6, 2)->nullable();
            $table->decimal('course', 6, 2)->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->string('nav_status', 60)->nullable();
            $table->string('destination_port', 150)->nullable();
            $table->enum('data_source', ['live_ais', 'historical', 'demonstration'])->default('live_ais');
            $table->string('ais_provider', 40)->nullable();
            $table->dateTime('recorded_at')->index();
            $table->timestamps();

            $table->index(['vessel_id', 'recorded_at']);
        });

        Schema::create('ais_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->index();
            $table->enum('status', ['success', 'failed', 'unconfigured'])->index();
            $table->unsignedInteger('vessels_received')->default(0);
            $table->unsignedInteger('vessels_upserted')->default(0);
            $table->text('message')->nullable();
            $table->json('meta')->nullable();
            $table->dateTime('synced_at')->index();
            $table->timestamps();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('vessel_id')->nullable()->after('carrier_id')->constrained('vessels')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vessel_id');
        });

        Schema::dropIfExists('ais_sync_logs');
        Schema::dropIfExists('vessel_positions');
        Schema::dropIfExists('vessels');
    }
};
