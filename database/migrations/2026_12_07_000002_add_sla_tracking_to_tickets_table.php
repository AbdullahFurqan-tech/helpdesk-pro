<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            // The response clock; `due_at` remains the resolution deadline.
            $table->timestamp('response_due_at')->nullable()->after('due_at');

            // Snapshot written by the scheduler, used for filtering.
            $table->string('sla_status')->default('normal')->after('response_due_at');

            // Set the first time a breach is escalated, so it happens only once.
            $table->timestamp('escalated_at')->nullable()->after('sla_status');

            $table->index(['sla_status', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['sla_status', 'status']);
            $table->dropColumn(['response_due_at', 'sla_status', 'escalated_at']);
        });
    }
};
