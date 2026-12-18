<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * « Où nager » (SwimSpot) : piscines et lieux de baignade de la Deux-Sèvres et des départements voisins.
 * Remplace le module Installations : les installations existantes sont recopiées (piscine du club).
 * Relançable.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('swim_spots')) {
            Schema::create('swim_spots', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('slug', 180)->unique();
                $table->string('type', 30)->default('piscine_couverte');
                $table->boolean('is_club')->default(false);
                $table->boolean('is_published')->default(true);
                $table->string('address', 255)->nullable();
                $table->string('postal_code', 10)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('department', 3)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('website', 500)->nullable();
                $table->text('description')->nullable();
                $table->text('opening_hours')->nullable();
                $table->string('opening_period', 20)->default('annee');   // annee, ete, autre
                $table->string('period_note', 255)->nullable();
                $table->text('prices')->nullable();
                $table->text('rules')->nullable();
                $table->text('access')->nullable();
                $table->json('equipment')->nullable();
                $table->json('photos')->nullable();
                $table->string('data_es_id', 50)->nullable()->unique();   // n° d'installation du recensement (Data ES)
                $table->timestamp('data_es_synced_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['is_published', 'department'], 'swim_spots_pub_dep_idx');
            });
        }

        if (! Schema::hasTable('swim_spot_pools')) {
            Schema::create('swim_spot_pools', function (Blueprint $table) {
                $table->id();
                $table->foreignId('swim_spot_id')->constrained()->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('kind', 20)->default('sportif');            // sportif, ludique, apprentissage, mixte, plongee, eau_libre, autre
                $table->string('setting', 20)->nullable();                 // interieur, exterieur, decouvrable
                $table->decimal('length', 6, 2)->nullable();
                $table->decimal('width', 6, 2)->nullable();
                $table->unsignedTinyInteger('lanes')->nullable();
                $table->decimal('depth_min', 4, 2)->nullable();
                $table->decimal('depth_max', 4, 2)->nullable();
                $table->unsignedTinyInteger('temperature')->nullable();
                $table->text('notes')->nullable();
                $table->string('data_es_id', 50)->nullable()->unique();    // n° d'équipement du recensement
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $this->copyInstallations();
    }

    /** Reprise du module Installations : chaque « service » devient une piscine du club, structures et espaces des bassins. */
    private function copyInstallations(): void
    {
        if (! Schema::hasTable('services') || DB::table('swim_spots')->whereNull('data_es_id')->exists()) {
            return;
        }
        foreach (DB::table('services')->orderBy('id')->get() as $service) {
            $slug = $service->slug ?: Str::slug($service->name);
            if (DB::table('swim_spots')->where('slug', $slug)->exists()) {
                $slug .= '-' . $service->id;
            }
            $spotId = DB::table('swim_spots')->insertGetId([
                'name' => $service->name,
                'slug' => $slug,
                'type' => 'piscine_couverte',
                'is_club' => true,
                'is_published' => (bool) $service->is_active,
                'address' => $service->address ?? null,
                'department' => '79',
                'description' => $service->description,
                'opening_period' => 'annee',
                'photos' => json_encode(array_values(array_filter([$service->photo ?? null]))),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $order = 0;
            foreach (DB::table('structures')->where('service_id', $service->id)->orderBy('id')->get() as $structure) {
                $espaces = Schema::hasTable('espaces') ? DB::table('espaces')->where('structure_id', $structure->id)->orderBy('id')->get() : collect();
                $rows = $espaces->isEmpty() ? collect([$structure]) : $espaces;
                foreach ($rows as $row) {
                    $zones = isset($row->structure_id) && Schema::hasTable('zones')
                        ? DB::table('zones')->where('espace_id', $row->id)->pluck('name')->implode(', ') : '';
                    $notes = trim(strip_tags((string) $row->description) . ($zones !== '' ? "\nZones : " . $zones : ''));
                    DB::table('swim_spot_pools')->insert([
                        'swim_spot_id' => $spotId,
                        'name' => isset($row->structure_id) ? $structure->name . ' — ' . $row->name : $row->name,
                        'kind' => 'sportif',
                        'notes' => $notes !== '' ? $notes : null,
                        'sort_order' => ++$order,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('swim_spot_pools');
        Schema::dropIfExists('swim_spots');
    }
};
