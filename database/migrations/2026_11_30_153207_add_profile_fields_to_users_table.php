<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('partner_type')->nullable();
            $table->string('phone')->nullable();
            $table->string('company_name')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('professional_document_path')->nullable();
            $table->string('professional_status')->default('none');
            $table->string('account_status')->default('active');
            $table->string('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->boolean('show_phone')->default(true);
            $table->boolean('show_email')->default(false);
            $table->timestamp('consent_gcu_at')->nullable();
            $table->string('email_verification_token')->nullable()->unique();
            $table->json('notification_preferences')->nullable();
            $table->timestamp('purge_at')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'partner_type',
                'phone',
                'company_name',
                'registration_number',
                'professional_document_path',
                'professional_status',
                'account_status',
                'bio',
                'avatar_path',
                'city',
                'address',
                'show_phone',
                'show_email',
                'consent_gcu_at',
                'email_verification_token',
                'notification_preferences',
                'purge_at',
            ]);
        });
    }
};
