<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_updates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('label')->default('Jaunums');
            $table->text('text');
            $table->string('icon')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        DB::table('site_updates')->insert([
            ['title' => 'Radu Burziņš', 'label' => 'Jaunums', 'text' => 'Tagad ir iespēja instalēt Radu Burziņš kā aplikāciju telefonā.', 'icon' => '📲', 'is_featured' => true, 'is_published' => true, 'sort_order' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Paziņojumi', 'label' => 'Jaunums', 'text' => 'Ir iespēja saņemt paziņojumus par jaunām iespējām un uzlabojumiem.', 'icon' => '🔔', 'is_featured' => false, 'is_published' => true, 'sort_order' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Radu pērles', 'label' => 'Jauna sadaļa', 'text' => 'Ģimenes atmiņas, citātus un notikumus tagad vari dalīties kartītēs ar foto un video.', 'icon' => '💎', 'is_featured' => false, 'is_published' => true, 'sort_order' => 30, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Radu pērļu reakcijas', 'label' => 'Jaunums', 'text' => 'Uz katru pērli tagad vari ātri reaģēt, mainīt vai noņemt savu reakciju.', 'icon' => '🎉', 'is_featured' => false, 'is_published' => true, 'sort_order' => 40, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Pārskatīta navigācija', 'label' => 'Uzlabojums', 'text' => 'Navigācija datorā un mobilajā ierīcē tagad ir vienkāršāka un sakārtotāka.', 'icon' => '🧭', 'is_featured' => false, 'is_published' => true, 'sort_order' => 50, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Atsauksmes un idejas', 'label' => 'Jaunums', 'text' => 'Tagad vietnes veidotājam vari nosūtīt ieteikumu vai atsauksmi tieši no sākumlapas.', 'icon' => '💡', 'is_featured' => false, 'is_published' => true, 'sort_order' => 60, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_updates');
    }
};
