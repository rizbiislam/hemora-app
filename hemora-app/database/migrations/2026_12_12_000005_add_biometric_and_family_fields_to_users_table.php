<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('father_name', 120)->nullable()->after('name');
            $table->date('date_of_birth')->nullable()->after('father_name');
            $table->decimal('height_cm', 5, 1)->nullable()->after('blood_group');
            $table->decimal('weight_kg', 5, 1)->nullable()->after('height_cm');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'father_name',
                'date_of_birth',
                'height_cm',
                'weight_kg',
            ]);
        });
    }
};
