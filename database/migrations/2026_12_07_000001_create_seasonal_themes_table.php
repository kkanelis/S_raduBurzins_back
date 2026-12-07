<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_themes', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('name');
            $table->string('mode', 10)->default('off');
            $table->string('auto_start', 5)->nullable();
            $table->string('auto_end', 5)->nullable();
            $table->string('countdown_target', 5)->nullable();
            $table->string('countdown_label')->nullable();
            $table->string('banner_title');
            $table->text('banner_text')->nullable();
            $table->boolean('snow_enabled')->default(true);
            $table->smallInteger('priority')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('seasonal_themes')->insert([
            'key' => 'christmas',
            'name' => 'Ziemassvētki',
            'mode' => 'off',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
            'countdown_target' => '12-24',
            'countdown_label' => 'Līdz Ziemassvētkiem',
            'banner_title' => 'Priecīgus Ziemassvētkus!',
            'banner_text' => 'Lai ģimene vienmēr kopā.',
            'snow_enabled' => true,
            'priority' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_themes');
    }
};
