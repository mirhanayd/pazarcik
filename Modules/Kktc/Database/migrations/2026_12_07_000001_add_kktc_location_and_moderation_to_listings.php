<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            // city = ilçe adı (mevcut alan), district = köy/belde, neighborhood = mahalle.
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('neighborhood_id')->nullable()->constrained('neighborhoods')->nullOnDelete();
            $table->string('district')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('item_condition', 24)->nullable();
            $table->string('moderation_status', 16)->nullable();
            $table->json('moderation_flags')->nullable();

            $table->index(['status', 'city', 'district_id'], 'listings_kktc_location_index');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            $table->dropIndex('listings_kktc_location_index');
            $table->dropConstrainedForeignId('district_id');
            $table->dropConstrainedForeignId('neighborhood_id');
            $table->dropColumn(['district', 'neighborhood', 'item_condition', 'moderation_status', 'moderation_flags']);
        });
    }
};
