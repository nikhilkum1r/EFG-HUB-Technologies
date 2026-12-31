<?php

use App\Enums\ApplicationDocumentTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A private customer uploads both a passport and a national ID card (front and back),
 * as on the client's KYC list.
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
            $table->enum('document_type', ['id_front', 'id_back', 'selfie', 'proof_of_address', 'residence_permit', 'bank_statements', 'proof_of_income', 'company_registration', 'company_articles', 'company_proof_of_address', 'other'])->change();
        });
    }
};
