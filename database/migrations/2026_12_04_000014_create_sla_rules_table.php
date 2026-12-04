<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // Priority key the rule applies to; null means "any priority".
            $table->string('priority')->nullable();

            // Department the rule applies to; null means "the whole desk".
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedSmallInteger('first_response_hours')->default(8);
            $table->unsignedSmallInteger('resolution_hours')->default(72);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['priority', 'department_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_rules');
    }
};
