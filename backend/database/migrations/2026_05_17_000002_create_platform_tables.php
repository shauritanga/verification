<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('scope');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('legal_name');
            $table->string('trading_name')->nullable();
            $table->string('registration_number')->unique();
            $table->text('tax_id')->nullable();
            $table->json('address')->nullable();
            $table->string('contact_name');
            $table->string('contact_email')->index();
            $table->string('status')->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('suspended_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('company_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->index();
            $table->string('status')->default('active')->index();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'user_id', 'role']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->text('date_of_birth')->nullable();
            $table->string('primary_email')->index();
            $table->text('primary_phone')->nullable();
            $table->string('identity_status')->default('unverified')->index();
            $table->uuid('duplicate_group_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employee_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('id_type');
            $table->string('id_number_hash')->index();
            $table->text('id_number_encrypted');
            $table->char('country', 2);
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_provider')->nullable();
            $table->timestamps();
            $table->unique(['id_type', 'id_number_hash', 'country']);
        });

        Schema::create('employment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('job_title');
            $table->string('department')->nullable();
            $table->string('employment_type');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('current_status');
            $table->string('reason_for_leaving')->nullable();
            $table->text('reason_details')->nullable();
            $table->string('rehire_eligibility')->default('not_disclosed');
            $table->string('status')->default('draft')->index();
            $table->timestamp('employee_visible_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['company_id', 'employee_id']);
        });

        Schema::create('disciplinary_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('employment_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('incident_date');
            $table->string('category');
            $table->text('description');
            $table->text('action_taken');
            $table->string('severity')->default('low');
            $table->string('employee_ack_status')->default('pending');
            $table->text('employee_response')->nullable();
            $table->string('status')->default('draft')->index();
            $table->text('removed_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['company_id', 'employee_id']);
        });

        Schema::create('evidence_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->string('storage_disk')->default('local');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256_hash')->index();
            $table->string('malware_scan_status')->default('pending');
            $table->string('visibility')->default('private');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requesting_company_id')->constrained('companies');
            $table->foreignId('requester_user_id')->constrained('users');
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applicant_name');
            $table->string('applicant_email')->index();
            $table->string('applicant_phone')->nullable();
            $table->string('purpose');
            $table->json('requested_categories');
            $table->string('status')->default('draft')->index();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['requesting_company_id', 'status']);
        });

        Schema::create('consent_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('requesting_company_id')->constrained('companies');
            $table->string('purpose');
            $table->json('requested_categories');
            $table->timestamp('expires_at');
            $table->string('status')->default('pending')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consent_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('requesting_company_id')->constrained('companies');
            $table->json('scope');
            $table->string('purpose');
            $table->timestamp('approved_at');
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->string('legal_text_version')->default('v1');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('company_id')->constrained();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->text('reason');
            $table->string('status')->default('submitted')->index();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('company_response')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users');
            $table->text('message');
            $table->foreignId('attachment_file_id')->nullable()->constrained('evidence_files')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('requesting_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type');
            $table->string('status')->default('generated')->index();
            $table->string('storage_path')->nullable();
            $table->string('checksum')->nullable();
            $table->string('legal_disclaimer_version')->default('v1');
            $table->timestamp('expires_at')->nullable()->index();
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('report_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('accessed_at');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role')->nullable();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action')->index();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->uuid('request_id')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
            $table->string('type')->default('string');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('data_retention_policies', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type')->unique();
            $table->unsignedInteger('retention_days');
            $table->unsignedInteger('archive_after_days')->nullable();
            $table->unsignedInteger('delete_after_days')->nullable();
            $table->boolean('legal_hold_supported')->default(true);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'data_retention_policies', 'system_settings', 'audit_logs', 'report_access_logs', 'reports',
            'notifications', 'dispute_messages', 'disputes', 'consents', 'consent_requests', 'verification_requests',
            'evidence_files', 'disciplinary_records', 'employment_records', 'employee_identities',
            'employees', 'company_users', 'companies', 'role_permissions', 'permissions', 'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
