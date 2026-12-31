<?php

use App\Models\AccountApplication;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 07: the reviewer, internal notes, what the customer was asked to correct, and the
 * account opened on approval. A customer who corrects an application signs it again, so
 * an application may now keep more than one signature record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_applications', function (Blueprint $table) {
            $table->foreignIdFor(Admin::class, 'assigned_admin_id')->nullable()->after('status')->constrained('admins')->nullOnDelete();
            $table->json('requested_steps')->nullable()->after('current_step');
        });

        // The index comes first: MySQL needs one for the foreign key before the unique index can go.
        Schema::table('application_signatures', function (Blueprint $table) {
            $table->index('account_application_id', 'application_signatures_application_index');
        });
        Schema::table('application_signatures', function (Blueprint $table) {
            $table->dropUnique(['account_application_id']);
        });

        Schema::create('application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(AccountApplication::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Admin::class)->constrained('admins');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained();
            $table->foreignIdFor(AccountApplication::class)->unique()->constrained();
            $table->string('account_number', 20)->unique();
            $table->string('payment_reference', 20)->unique();
            $table->string('type', 20);
            $table->char('currency', 3);
            $table->string('status', 20)->index();
            $table->timestamp('opened_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('application_notes');

        Schema::table('application_signatures', function (Blueprint $table) {
            $table->unique('account_application_id');
        });
        Schema::table('application_signatures', function (Blueprint $table) {
            $table->dropIndex('application_signatures_application_index');
        });

        Schema::table('account_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignIdFor(Admin::class, 'assigned_admin_id');
            $table->dropColumn('requested_steps');
        });
    }
};
