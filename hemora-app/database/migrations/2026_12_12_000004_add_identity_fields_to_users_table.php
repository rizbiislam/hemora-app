<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('city');
            $table->string('emergency_contact', 120)->nullable()->after('phone');
            $table->string('occupation', 100)->nullable()->after('emergency_contact');
            $table->string('nid_no', 40)->nullable()->after('occupation');
            $table->string('driving_license_no', 40)->nullable()->after('nid_no');
            $table->string('passport_no', 40)->nullable()->after('driving_license_no');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'emergency_contact',
                'occupation',
                'nid_no',
                'driving_license_no',
                'passport_no',
            ]);
        });
    }
};
