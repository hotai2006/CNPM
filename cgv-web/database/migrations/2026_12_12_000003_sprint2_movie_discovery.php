<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            $table->string('ngon_ngu', 120)->default('Phụ đề Tiếng Việt')->after('nhan_do_tuoi');
            $table->string('trailer_url', 255)->nullable()->after('hero');
        });
    }

    public function down(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            $table->dropColumn(['ngon_ngu', 'trailer_url']);
        });
    }
};
