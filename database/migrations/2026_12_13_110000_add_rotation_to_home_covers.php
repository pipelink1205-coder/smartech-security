<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_covers', function (Blueprint $table) {
            $table->boolean('rotate_enabled')->default(true)->after('video');
            $table->unsignedSmallInteger('rotate_interval')->default(6)->after('rotate_enabled');
            $table->unsignedTinyInteger('rotate_max')->default(5)->after('rotate_interval');
            $table->json('rotate_sources')->nullable()->after('rotate_max');
        });
    }

    public function down(): void
    {
        Schema::table('home_covers', function (Blueprint $table) {
            $table->dropColumn(['rotate_enabled', 'rotate_interval', 'rotate_max', 'rotate_sources']);
        });
    }
};
