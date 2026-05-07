<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil', function (Blueprint $table) {
            $table->double('hasil_kmeans')->nullable()->after('cluster');
            $table->double('jarak_c1')->nullable()->after('hasil_kmeans');
            $table->double('jarak_c2')->nullable()->after('jarak_c1');
            $table->double('jarak_c3')->nullable()->after('jarak_c2');
        });
    }

    public function down(): void
    {
        Schema::table('hasil', function (Blueprint $table) {
            $table->dropColumn([
                'hasil_kmeans',
                'jarak_c1',
                'jarak_c2',
                'jarak_c3',
            ]);
        });
    }
};
