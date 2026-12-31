<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 09: bank transactions staff record from the company's bank statement, what customers
 * say they have paid (never a credit), and the daily reconciliation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('bank_reference', 100)->unique();
            $table->decimal('amount', 20, 4);
            $table->char('currency', 3);
            $table->date('value_date');
            $table->string('payer_name', 150);
            $table->string('reference_text')->nullable();
            $table->string('status', 30)->index();
            $table->foreignIdFor(Account::class)->nullable()->constrained()->restrictOnDelete();
            $table->text('match_note')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by')->constrained('admins')->restrictOnDelete();
            $table->foreignId('matched_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deposit_declarations', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained();
            $table->foreignIdFor(Account::class)->constrained()->restrictOnDelete();
            $table->decimal('amount', 20, 4);
            $table->date('paid_on');
            $table->string('status', 30);
            $table->foreignId('receipt_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('bank_transaction_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['account_id', 'status']);
        });

        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('statement_date');
            $table->char('currency', 3);
            foreach (['statement_balance', 'ledger_bank_balance', 'customer_liabilities', 'adjustments', 'unposted', 'difference'] as $amount) {
                $table->decimal($amount, 20, 4);
            }
            $table->text('note')->nullable();
            $table->foreignId('prepared_by')->constrained('admins')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliations');
        Schema::dropIfExists('deposit_declarations');
        Schema::dropIfExists('bank_transactions');
    }
};
