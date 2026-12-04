<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('priorities', function (Blueprint $table) {
            $table->id();

            // Matches App\Enums\TicketPriority values.
            $table->string('key')->unique();
            $table->text('description')->nullable();

            // Defaults used to derive a due date when no SLA rule is more specific.
            $table->unsignedSmallInteger('first_response_hours')->default(8);
            $table->unsignedSmallInteger('resolution_hours')->default(72);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('priorities');
    }
};
