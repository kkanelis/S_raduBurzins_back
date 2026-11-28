<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cover_path')->nullable()->after('avatar_path');
            $table->text('profile_description')->nullable();
            $table->string('location')->nullable();
            $table->boolean('location_visible')->default(true);
            $table->text('hobbies')->nullable();
            $table->text('extra_info')->nullable();
            $table->text('quote')->nullable();
            $table->json('profile_design')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'cover_path',
                'profile_description',
                'location',
                'location_visible',
                'hobbies',
                'extra_info',
                'quote',
                'profile_design',
            ]);
        });
    }
};
