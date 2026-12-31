<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Connect with us" form: the extra enquiry fields, and an optional message.
 * The site no longer publishes a phone number, so the old default fraud notice is reworded.
 */
return new class extends Migration
{
    private const OLD_NOTICE = 'We will never ask for your password, PIN or one-time code by email, phone or chat. If in doubt, contact us on the official number.';

    private const NEW_NOTICE = 'We will never ask for your password, PIN or one-time code by email, phone or chat. If in doubt, contact us through the contact form.';

    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('salutation', 10)->nullable()->after('id');
            $table->string('first_name', 60)->nullable()->after('salutation');
            $table->string('last_name', 60)->nullable()->after('first_name');
            $table->char('country', 2)->nullable()->after('phone');
            $table->string('state', 100)->nullable()->after('country');
            $table->string('city', 100)->nullable()->after('state');
            $table->string('referral_source', 20)->nullable()->after('city');
            $table->string('referral_other', 150)->nullable()->after('referral_source');
            $table->timestamp('consented_at')->nullable()->after('message');
            $table->text('message')->nullable()->change();
        });

        DB::table('settings')->where(['group' => 'general', 'key' => 'fraud_notice', 'value' => self::OLD_NOTICE])->update(['value' => self::NEW_NOTICE]);
        Cache::flush();
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['salutation', 'first_name', 'last_name', 'country', 'state', 'city', 'referral_source', 'referral_other', 'consented_at']);
        });
    }
};
