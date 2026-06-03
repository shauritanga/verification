<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('status')->default('active')->after('password');
            $table->boolean('mfa_enabled')->default(false)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('mfa_enabled');
            $table->timestamp('accepted_terms_at')->nullable()->after('last_login_at');
            $table->timestamp('accepted_privacy_at')->nullable()->after('accepted_terms_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone',
                'status',
                'mfa_enabled',
                'last_login_at',
                'accepted_terms_at',
                'accepted_privacy_at',
            ]);
        });
    }
};
