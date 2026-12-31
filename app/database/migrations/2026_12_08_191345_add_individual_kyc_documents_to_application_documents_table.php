<?php

use App\Enums\ApplicationDocumentTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the client's private-account KYC documents: residence visa or permit, bank
 * statements (last 3–6 months) and proof of income or source of funds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_documents', function (Blueprint $table): void {
            $table->enum('document_type', ApplicationDocumentTypeEnum::getValuesForMigration())->change();
        });
    }

    public function down(): void
    {
        Schema::table('application_documents', function (Blueprint $table): void {
            $table->enum('document_type', ['id_front', 'id_back', 'selfie', 'proof_of_address', 'company_registration', 'company_articles', 'company_proof_of_address', 'other'])->change();
        });
    }
};
