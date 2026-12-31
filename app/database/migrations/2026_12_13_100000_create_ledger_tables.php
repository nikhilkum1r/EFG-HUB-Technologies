<?php

use App\Models\Account;
use App\Models\Admin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 08: the double-entry ledger. Every balance comes from journal_lines; there is no
 * balance column. Journals and lines are append-only: database triggers refuse UPDATE and
 * DELETE, and the models refuse them too. A mistake is corrected with a new journal.
 */
return new class extends Migration
{
    private const PERMANENT = ['journal_entries', 'journal_lines'];

    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('type', 10);
            $table->foreignIdFor(Account::class)->nullable()->unique()->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('type', 20)->index();
            $table->string('description');
            $table->text('reason')->nullable();
            $table->string('external_reference', 100)->nullable();
            $table->nullableMorphs('source');
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('reverses_journal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('posted_by')->constrained('admins')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->restrictOnDelete();
            $table->foreignIdFor(Account::class)->nullable()->constrained()->restrictOnDelete();
            $table->string('direction', 6);
            $table->decimal('amount', 20, 4);
            $table->char('currency', 3);

            $table->index(['account_id', 'journal_entry_id']);
        });

        Schema::create('account_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Account::class)->constrained()->restrictOnDelete();
            $table->decimal('amount', 20, 4);
            $table->text('reason');
            $table->foreignIdFor(Admin::class, 'placed_by')->constrained('admins')->restrictOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->foreignIdFor(Admin::class, 'released_by')->nullable()->constrained('admins')->restrictOnDelete();
            $table->text('release_reason')->nullable();
            $table->timestamps();
        });

        $driver = DB::getDriverName();

        foreach (self::PERMANENT as $name) {
            foreach (['update', 'delete'] as $event) {
                match ($driver) {
                    'mysql', 'mariadb' => DB::unprepared("CREATE TRIGGER {$name}_no_{$event} BEFORE {$event} ON {$name} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$name} is append-only'"),
                    'sqlite' => DB::unprepared("CREATE TRIGGER {$name}_no_{$event} BEFORE {$event} ON {$name} BEGIN SELECT RAISE(ABORT, '{$name} is append-only'); END"),
                    default => null,
                };
            }
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_amount_positive CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_holds');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('ledger_accounts');
    }
};
