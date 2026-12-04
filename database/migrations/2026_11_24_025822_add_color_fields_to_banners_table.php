<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->string('bg_start')->default('#fff8e1')->after('tema');
            $table->string('bg_mid')->default('#ffecb3')->after('bg_start');
            $table->string('bg_end')->default('#ffe082')->after('bg_mid');
            $table->string('text_color')->default('#1c1917')->after('bg_end');
            $table->string('highlight_color')->default('#DC2626')->after('text_color');
            $table->string('button_color')->default('#16A34A')->after('highlight_color');
            $table->string('badge_bg')->default('#fde68a')->after('button_color');
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table): void {
            $table->dropColumn(['bg_start', 'bg_mid', 'bg_end', 'text_color', 'highlight_color', 'button_color', 'badge_bg']);
        });
    }
};
