<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Compétitions → déplacement et covoiturage organisés par les familles :
 * mode de déplacement, places aller / retour, accompagnateurs, téléphone du conducteur (partagé avec sa voiture),
 * et voitures formées (un nageur dans la voiture d'une famille, pour l'aller ou le retour).
 * `needs_seat` et `seats_offered` (existants) servent pour l'aller.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competition_attendances', function (Blueprint $table) {
            $table->string('travel_mode', 20)->nullable()->after('seats_offered');
            $table->boolean('needs_seat_return')->default(false)->after('travel_mode');
            $table->unsignedTinyInteger('seats_return')->default(0)->after('needs_seat_return');
            $table->json('travel_with')->nullable()->after('seats_return');
            $table->unsignedTinyInteger('adults_count')->default(0)->after('travel_with');
            $table->string('driver_phone', 20)->nullable()->after('adults_count');
            $table->boolean('share_phone')->default(false)->after('driver_phone');
        });

        // Réponses déjà données : on reprend « cherche une place » et « places proposées » pour l'aller et le retour
        DB::table('competition_attendances')->where('needs_seat', true)
            ->update(['travel_mode' => 'cherche_place', 'needs_seat_return' => true]);
        DB::table('competition_attendances')->where('needs_seat', false)->where('seats_offered', '>', 0)
            ->update(['travel_mode' => 'covoiturage', 'seats_return' => DB::raw('seats_offered')]);

        Schema::create('competition_rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_attendance_id')->constrained('competition_attendances')->cascadeOnDelete();
            $table->foreignId('passenger_attendance_id')->constrained('competition_attendances')->cascadeOnDelete();
            $table->string('leg', 6); // aller | retour
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['passenger_attendance_id', 'leg']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_rides');
        Schema::table('competition_attendances', function (Blueprint $table) {
            $table->dropColumn(['travel_mode', 'needs_seat_return', 'seats_return', 'travel_with', 'adults_count', 'driver_phone', 'share_phone']);
        });
    }
};
