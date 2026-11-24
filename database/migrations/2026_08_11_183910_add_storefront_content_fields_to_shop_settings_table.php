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
            $table->string('hero_image')->nullable()->after('footer_about_text');
            $table->string('hero_cta_menu_text')->nullable()->after('hero_image');
            $table->string('hero_cta_offers_text')->nullable()->after('hero_cta_menu_text');
            $table->string('hero_cta_register_text')->nullable()->after('hero_cta_offers_text');
            $table->json('hero_stats')->nullable()->after('hero_cta_register_text');
            $table->json('features')->nullable()->after('hero_stats');
            $table->string('testimonials_eyebrow')->nullable()->after('features');
            $table->string('testimonials_title')->nullable()->after('testimonials_eyebrow');
            $table->json('testimonials')->nullable()->after('testimonials_title');
            $table->string('footer_brand_subtitle')->nullable()->after('testimonials');
            $table->string('footer_branches_title')->nullable()->after('footer_brand_subtitle');
            $table->string('footer_contact_title')->nullable()->after('footer_branches_title');
            $table->string('copyright_text')->nullable()->after('footer_contact_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->dropColumn([
                'hero_image',
                'hero_cta_menu_text',
                'hero_cta_offers_text',
                'hero_cta_register_text',
                'hero_stats',
                'features',
                'testimonials_eyebrow',
                'testimonials_title',
                'testimonials',
                'footer_brand_subtitle',
                'footer_branches_title',
                'footer_contact_title',
                'copyright_text',
            ]);
        });
    }
};
