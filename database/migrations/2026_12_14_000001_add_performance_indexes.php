<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            // Reports count resolved tickets inside a date range.
            $table->index('resolved_at');

            // The escalation report filters on the escalation timestamp.
            $table->index('escalated_at');

            // Overdue counts and the SLA sweep filter by status and deadline.
            $table->index(['status', 'due_at']);
        });

        Schema::table('ticket_replies', function (Blueprint $table): void {
            // Customer activity counts replies per author inside a date range.
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('notifications', function (Blueprint $table): void {
            // The bell lists one user's notifications, newest first.
            $table->index(['notifiable_type', 'notifiable_id', 'created_at'], 'notifications_inbox_index');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_inbox_index');
        });

        Schema::table('ticket_replies', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropIndex(['resolved_at']);
            $table->dropIndex(['escalated_at']);
            $table->dropIndex(['status', 'due_at']);
        });
    }
};
