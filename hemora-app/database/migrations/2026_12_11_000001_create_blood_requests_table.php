<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('blood_group', 3);
            $table->unsignedSmallInteger('units');
            $table->string('urgency', 16)->default('routine');
            $table->string('city', 100);
            $table->date('needed_by');
            $table->string('status', 24)->default('pending_review')->index();
            $table->timestamps();

            $table->index(['blood_group', 'city', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_requests');
    }
};
