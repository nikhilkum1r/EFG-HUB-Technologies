<?php

use App\Models\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual adjustments and reversals wait here until a second person approves them (D7).
 * A request with a journal_entry_id reverses that journal; without one it is an adjustment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Account::class)->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('direction', 10)->nullable();
            $table->decimal('amount', 20, 4)->nullable();
            $table->text('reason');
            $table->string('external_reference', 100)->nullable();
            $table->uuid('idempotency_key')->unique();
            $table->string('status', 20)->index();
            $table->foreignId('requested_by')->constrained('admins')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->text('decision_note')->nullable();
            $table->foreignId('posted_journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_requests');
    }
};
