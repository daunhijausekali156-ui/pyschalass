<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_banners', function (Blueprint $table) {
            $table->dropColumn('image_position');
            $table->decimal('crop_x',    5, 2)->default(50)->after('image_path'); // 0-100 %
            $table->decimal('crop_y',    5, 2)->default(50)->after('crop_x');     // 0-100 %
            $table->decimal('crop_zoom', 5, 2)->default(1)->after('crop_y');      // 1.0 – 3.0
        });
    }

    public function down(): void
    {
        Schema::table('dashboard_banners', function (Blueprint $table) {
            $table->dropColumn(['crop_x', 'crop_y', 'crop_zoom']);
            $table->string('image_position')->default('center center')->after('image_path');
        });
    }
};
