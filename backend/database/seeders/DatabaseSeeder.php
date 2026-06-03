<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'platform_admin', 'scope' => 'platform'],
            ['name' => 'company_admin', 'scope' => 'company'],
            ['name' => 'hr_officer', 'scope' => 'company'],
            ['name' => 'employee', 'scope' => 'self'],
            ['name' => 'recruiter', 'scope' => 'company'],
        ] as $role) {
            DB::table('roles')->updateOrInsert(['name' => $role['name']], [...$role, 'created_at' => now(), 'updated_at' => now()]);
        }

        $platformCompany = Company::firstOrCreate(
            ['registration_number' => 'PLATFORM'],
            [
                'legal_name' => 'Verification Platform',
                'contact_name' => 'Platform Operations',
                'contact_email' => 'admin@example.com',
                'status' => 'approved',
                'approved_at' => now(),
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Platform Admin', 'password' => 'password', 'status' => 'active', 'accepted_terms_at' => now(), 'accepted_privacy_at' => now()]
        );

        CompanyUser::updateOrCreate(
            ['company_id' => $platformCompany->id, 'user_id' => $admin->id, 'role' => 'platform_admin'],
            ['status' => 'active']
        );

        $company = Company::firstOrCreate(
            ['registration_number' => 'ACME-001'],
            [
                'legal_name' => 'Acme Manufacturing Ltd',
                'contact_name' => 'Jane HR',
                'contact_email' => 'hr@acme.test',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]
        );

        $companyAdmin = User::firstOrCreate(
            ['email' => 'company.admin@example.com'],
            ['name' => 'Company Admin', 'password' => 'password', 'status' => 'active', 'accepted_terms_at' => now(), 'accepted_privacy_at' => now()]
        );
        CompanyUser::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $companyAdmin->id, 'role' => 'company_admin'],
            ['status' => 'active']
        );

        $employeeUser = User::firstOrCreate(
            ['email' => 'employee@example.com'],
            ['name' => 'Employee Applicant', 'password' => 'password', 'status' => 'active', 'accepted_terms_at' => now(), 'accepted_privacy_at' => now()]
        );
        CompanyUser::updateOrCreate(
            ['company_id' => $platformCompany->id, 'user_id' => $employeeUser->id, 'role' => 'employee'],
            ['status' => 'active']
        );

        $employee = Employee::firstOrCreate(
            ['primary_email' => 'employee@example.com'],
            ['user_id' => $employeeUser->id, 'full_name' => 'Employee Applicant', 'identity_status' => 'verified']
        );

        EmploymentRecord::firstOrCreate(
            ['company_id' => $company->id, 'employee_id' => $employee->id, 'job_title' => 'Operations Associate'],
            [
                'created_by' => $companyAdmin->id,
                'approved_by' => $companyAdmin->id,
                'department' => 'Operations',
                'employment_type' => 'full_time',
                'start_date' => now()->subYears(2)->toDateString(),
                'end_date' => now()->subMonths(1)->toDateString(),
                'current_status' => 'resigned',
                'reason_for_leaving' => 'resigned',
                'rehire_eligibility' => 'eligible',
                'status' => 'approved',
                'employee_visible_at' => now(),
            ]
        );

        foreach ([
            ['entity_type' => 'employment_records', 'retention_days' => 2555, 'archive_after_days' => 2190, 'delete_after_days' => 2920],
            ['entity_type' => 'disciplinary_records', 'retention_days' => 1095, 'archive_after_days' => 730, 'delete_after_days' => 1460],
            ['entity_type' => 'consents', 'retention_days' => 2555, 'archive_after_days' => null, 'delete_after_days' => null],
            ['entity_type' => 'audit_logs', 'retention_days' => 3650, 'archive_after_days' => null, 'delete_after_days' => null],
        ] as $policy) {
            DB::table('data_retention_policies')->updateOrInsert(
                ['entity_type' => $policy['entity_type']],
                [...$policy, 'legal_hold_supported' => true, 'enabled' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        DB::table('system_settings')->updateOrInsert(['key' => 'report_disclaimer_v1'], [
            'value' => json_encode('This report is provided for employment verification and reference-checking purposes only. The platform does not make hiring decisions, does not recommend approval or rejection of any applicant, and does not guarantee future employee performance. Employers must make independent hiring decisions in compliance with applicable employment, privacy, and anti-discrimination laws.'),
            'type' => 'string',
            'updated_by' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
