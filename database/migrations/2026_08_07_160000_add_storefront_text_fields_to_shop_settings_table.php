<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->string('announcement_text')->nullable();
            $table->string('announcement_link_text')->nullable();
            $table->string('hotline_phone')->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('header_subtitle')->nullable();
            $table->string('hero_badge_text')->nullable();
            $table->string('hero_title_1')->nullable();
            $table->string('hero_title_2')->nullable();
            $table->text('hero_description')->nullable();
            $table->string('hero_search_placeholder')->nullable();
            $table->string('storefront_title')->nullable();
            $table->string('storefront_subtitle')->nullable();
            $table->text('footer_about_text')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->dropColumn([
                'announcement_text',
                'announcement_link_text',
                'hotline_phone',
                'opening_hours',
                'contact_email',
                'header_subtitle',
                'hero_badge_text',
                'hero_title_1',
                'hero_title_2',
                'hero_description',
                'hero_search_placeholder',
                'storefront_title',
                'storefront_subtitle',
                'footer_about_text',
            ]);
        });
    }
};
