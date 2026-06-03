<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\ConsentRequest;
use App\Models\Employee;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsentVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_generation_requires_employee_consent(): void
    {
        $this->seed();

        $company = Company::where('registration_number', 'ACME-001')->firstOrFail();
        $companyAdmin = User::where('email', 'company.admin@example.com')->firstOrFail();
        $employeeUser = User::where('email', 'employee@example.com')->firstOrFail();

        $verification = VerificationRequest::create([
            'requesting_company_id' => $company->id,
            'requester_user_id' => $companyAdmin->id,
            'employee_id' => $employeeUser->employee->id,
            'applicant_name' => 'Employee Applicant',
            'applicant_email' => 'employee@example.com',
            'purpose' => 'Pre-employment verification',
            'requested_categories' => ['employment'],
            'status' => 'consent_approved',
            'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($companyAdmin)
            ->postJson("/api/v1/verification-requests/{$verification->id}/reports")
            ->assertForbidden();
    }

    public function test_employee_consent_allows_scoped_report_generation(): void
    {
        $this->seed();

        $company = Company::where('registration_number', 'ACME-001')->firstOrFail();
        $companyAdmin = User::where('email', 'company.admin@example.com')->firstOrFail();
        $employeeUser = User::where('email', 'employee@example.com')->firstOrFail();

        $verificationResponse = $this->actingAs($companyAdmin)->postJson('/api/v1/verification-requests', [
            'requesting_company_id' => $company->id,
            'applicant_name' => 'Employee Applicant',
            'applicant_email' => 'employee@example.com',
            'purpose' => 'Pre-employment verification',
            'requested_categories' => ['employment'],
        ])->assertCreated();

        $verificationId = $verificationResponse->json('id');

        $this->actingAs($companyAdmin)
            ->postJson("/api/v1/verification-requests/{$verificationId}/send-consent")
            ->assertCreated();

        $consentRequest = ConsentRequest::where('verification_request_id', $verificationId)->firstOrFail();

        $this->actingAs($employeeUser)
            ->postJson("/api/v1/consent-requests/{$consentRequest->id}/approve")
            ->assertOk()
            ->assertJsonPath('consent_request.status', 'approved');

        $this->actingAs($companyAdmin)
            ->postJson("/api/v1/verification-requests/{$verificationId}/reports")
            ->assertCreated()
            ->assertJsonPath('type', 'employment_verification')
            ->assertJsonPath('payload.disclaimer', 'This report is provided for employment verification and reference-checking purposes only. The platform does not make hiring decisions, does not recommend approval or rejection of any applicant, and does not guarantee future employee performance. Employers must make independent hiring decisions in compliance with applicable employment, privacy, and anti-discrimination laws.');
    }

    public function test_pending_company_cannot_submit_employment_records(): void
    {
        $this->seed();

        $user = User::factory()->create();
        $employee = Employee::where('primary_email', 'employee@example.com')->firstOrFail();
        $company = Company::create([
            'legal_name' => 'Pending Co',
            'registration_number' => 'PENDING-001',
            'contact_name' => 'Pending Admin',
            'contact_email' => 'pending@example.com',
            'status' => 'pending',
        ]);

        CompanyUser::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role' => 'company_admin',
            'status' => 'active',
        ]);

        $this->actingAs($user)->postJson('/api/v1/employment-records', [
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'job_title' => 'Clerk',
            'employment_type' => 'full_time',
            'start_date' => '2024-01-01',
            'current_status' => 'current',
        ])->assertForbidden();
    }
}
