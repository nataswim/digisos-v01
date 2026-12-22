<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Espace adhérent :
 *  - suggestions des adhérents, rangées avec celles du comité (source « member »), anonymat possible,
 *    réponse du comité visible par l'adhérent ;
 *  - jeton secret du lien d'abonnement à l'agenda (iCal) de chaque compte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committee_suggestions', function (Blueprint $table) {
            $table->string('source', 10)->default('committee')->after('type');      // committee | member
            $table->boolean('is_anonymous')->default(false)->after('source');
            $table->text('reply')->nullable()->after('proposal');                    // réponse visible par l'adhérent
            $table->foreignId('replied_by')->nullable()->after('reply')->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable()->after('replied_by');
            $table->timestamp('reply_seen_at')->nullable()->after('replied_at');
            $table->index('source');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('calendar_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['calendar_token']);
            $table->dropColumn('calendar_token');
        });
        Schema::table('committee_suggestions', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropConstrainedForeignId('replied_by');
            $table->dropColumn(['source', 'is_anonymous', 'reply', 'replied_at', 'reply_seen_at']);
        });
    }
};
