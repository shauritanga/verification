<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Consent;
use App\Models\ConsentRequest;
use App\Models\DisciplinaryRecord;
use App\Models\Dispute;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\EvidenceFile;
use App\Models\Report;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PlatformController extends Controller
{
    private const DISCLAIMER = 'This report is provided for employment verification and reference-checking purposes only. The platform does not make hiring decisions, does not recommend approval or rejection of any applicant, and does not guarantee future employee performance. Employers must make independent hiring decisions in compliance with applicable employment, privacy, and anti-discrimination laws.';

    public function dashboard(Request $request)
    {
        $user = $request->user();

        if ($user->isPlatformAdmin()) {
            return response()->json([
                'total_companies' => Company::count(),
                'pending_company_approvals' => Company::where('status', 'pending')->count(),
                'total_employees' => Employee::count(),
                'total_verification_requests' => VerificationRequest::count(),
                'pending_disputes' => Dispute::whereIn('status', ['submitted', 'under_review'])->count(),
                'flagged_records' => DisciplinaryRecord::whereIn('status', ['pending_approval', 'disputed'])->count(),
                'suspended_companies' => Company::where('status', 'suspended')->count(),
                'recent_audit_logs' => DB::table('audit_logs')->latest('created_at')->limit(10)->get(),
            ]);
        }

        $companyId = $this->primaryCompanyId($user);

        if ($companyId && $this->hasAnyRole($user, ['company_admin', 'hr_officer', 'recruiter'], $companyId)) {
            return response()->json([
                'employee_records_created' => EmploymentRecord::where('company_id', $companyId)->count(),
                'pending_approvals' => EmploymentRecord::where('company_id', $companyId)->where('status', 'pending_approval')->count(),
                'verification_requests_received' => VerificationRequest::where('requesting_company_id', $companyId)->count(),
                'disputed_records' => Dispute::where('company_id', $companyId)->whereIn('status', ['submitted', 'under_review'])->count(),
                'recent_company_audit_logs' => DB::table('audit_logs')->where('company_id', $companyId)->latest('created_at')->limit(10)->get(),
            ]);
        }

        $employee = $user->employee;

        return response()->json([
            'my_records' => $employee ? EmploymentRecord::where('employee_id', $employee->id)->count() : 0,
            'pending_consent_requests' => $employee ? ConsentRequest::where('employee_id', $employee->id)->where('status', 'pending')->count() : 0,
            'disputed_records' => $employee ? Dispute::where('employee_id', $employee->id)->whereIn('status', ['submitted', 'under_review'])->count() : 0,
            'resolved_disputes' => $employee ? Dispute::where('employee_id', $employee->id)->where('status', 'resolved')->count() : 0,
        ]);
    }

    public function createCompany(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'legal_name' => ['required', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:100', 'unique:companies,registration_number'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'array'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email'],
        ]);

        $company = Company::create([
            ...$data,
            'tax_id' => isset($data['tax_id']) ? encrypt($data['tax_id']) : null,
            'status' => 'pending',
        ]);

        CompanyUser::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'role' => 'company_admin',
            'status' => 'active',
        ]);

        $audit->log('company_created', $company, null, $company->toArray(), $company->id);

        return response()->json($company, 201);
    }

    public function showCompany(Request $request, Company $company)
    {
        abort_unless($request->user()->isPlatformAdmin() || $this->hasAnyRole($request->user(), ['company_admin', 'hr_officer', 'recruiter'], $company->id), 403);

        return response()->json($company);
    }

    public function decideCompany(Request $request, AuditLogger $audit, Company $company, string $decision)
    {
        abort_unless($request->user()->isPlatformAdmin(), 403);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $old = $company->toArray();
        $company->forceFill(match ($decision) {
            'approve' => ['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()],
            'reject' => ['status' => 'rejected', 'rejection_reason' => $data['reason'] ?? null],
            'suspend' => ['status' => 'suspended', 'suspended_reason' => $data['reason'] ?? null],
        })->save();

        $audit->log("company_{$decision}", $company, $old, $company->fresh()->toArray(), $company->id);

        return response()->json($company);
    }

    public function approveCompany(Request $request, AuditLogger $audit, Company $company)
    {
        return $this->decideCompany($request, $audit, $company, 'approve');
    }

    public function rejectCompany(Request $request, AuditLogger $audit, Company $company)
    {
        return $this->decideCompany($request, $audit, $company, 'reject');
    }

    public function suspendCompany(Request $request, AuditLogger $audit, Company $company)
    {
        return $this->decideCompany($request, $audit, $company, 'suspend');
    }

    public function inviteCompanyUser(Request $request, AuditLogger $audit, Company $company)
    {
        abort_unless($request->user()->isPlatformAdmin() || $request->user()->hasRole('company_admin', $company->id), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(['company_admin', 'hr_officer', 'recruiter'])],
        ]);

        $user = User::firstOrCreate(
            ['email' => $data['email']],
            ['name' => $data['name'], 'password' => Hash::make(str()->password(20)), 'status' => 'active']
        );

        $membership = CompanyUser::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $user->id, 'role' => $data['role']],
            ['status' => 'active', 'invited_by' => $request->user()->id]
        );

        $audit->log('company_user_invited', $membership, null, $membership->toArray(), $company->id);

        return response()->json($membership, 201);
    }

    public function createEmployee(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'primary_email' => ['required', 'email'],
            'primary_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $employee = Employee::create([
            'user_id' => $request->user()->hasRole('employee') ? $request->user()->id : null,
            'full_name' => $data['full_name'],
            'date_of_birth' => isset($data['date_of_birth']) ? encrypt($data['date_of_birth']) : null,
            'primary_email' => $data['primary_email'],
            'primary_phone' => isset($data['primary_phone']) ? encrypt($data['primary_phone']) : null,
        ]);

        $audit->log('employee_created', $employee);

        return response()->json($employee, 201);
    }

    public function myEmployeeProfile(Request $request)
    {
        return response()->json($request->user()->employee);
    }

    public function updateMyEmployeeProfile(Request $request, AuditLogger $audit)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 404);

        $data = $request->validate([
            'full_name' => ['sometimes', 'string', 'max:255'],
            'primary_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $old = $employee->toArray();
        if (isset($data['primary_phone'])) {
            $data['primary_phone'] = encrypt($data['primary_phone']);
        }
        $employee->update($data);
        $audit->log('employee_updated', $employee, $old, $employee->fresh()->toArray());

        return response()->json($employee);
    }

    public function verifyIdentity(Request $request, AuditLogger $audit)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 404);

        $data = $request->validate([
            'id_type' => ['required', 'in:national_id,passport,driver_license'],
            'id_number' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'size:2'],
        ]);

        DB::table('employee_identities')->updateOrInsert(
            [
                'id_type' => $data['id_type'],
                'id_number_hash' => hash('sha256', strtoupper($data['country']).'|'.$data['id_number']),
                'country' => strtoupper($data['country']),
            ],
            [
                'employee_id' => $employee->id,
                'id_number_encrypted' => encrypt($data['id_number']),
                'verified_at' => now(),
                'verification_provider' => 'manual_mvp',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $employee->update(['identity_status' => 'verified']);
        $audit->log('employee_identity_verified', $employee);

        return response()->json(['message' => 'Identity verified for MVP.']);
    }

    public function myRecords(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 404);

        return response()->json([
            'employment_records' => EmploymentRecord::where('employee_id', $employee->id)->latest()->get(),
            'disciplinary_records' => DisciplinaryRecord::where('employee_id', $employee->id)->latest()->get(),
            'disputes' => Dispute::where('employee_id', $employee->id)->latest()->get(),
        ]);
    }

    public function saveEmploymentRecord(Request $request, AuditLogger $audit, ?EmploymentRecord $record = null)
    {
        $data = $request->validate([
            'company_id' => ['required_without:id', 'integer', 'exists:companies,id'],
            'employee_id' => ['required_without:id', 'integer', 'exists:employees,id'],
            'job_title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,internship,temporary'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'current_status' => ['required', 'in:current,resigned,terminated,contract_ended,retired,laid_off'],
            'reason_for_leaving' => ['nullable', 'string', 'max:255'],
            'reason_details' => ['nullable', 'string', 'max:4000'],
            'rehire_eligibility' => ['nullable', 'in:eligible,not_eligible,conditional,not_disclosed'],
        ]);

        $companyId = $record?->company_id ?? $data['company_id'];
        $this->assertApprovedCompanyActor($request, $companyId, ['company_admin', 'hr_officer']);

        $old = $record?->toArray();
        $record = $record
            ? tap($record)->update($data)
            : EmploymentRecord::create([...$data, 'created_by' => $request->user()->id, 'status' => 'draft']);

        $audit->log($old ? 'employment_record_updated' : 'employment_record_created', $record, $old, $record->fresh()->toArray(), $companyId);

        return response()->json($record, $old ? 200 : 201);
    }

    public function createEmploymentRecord(Request $request, AuditLogger $audit)
    {
        return $this->saveEmploymentRecord($request, $audit);
    }

    public function updateEmploymentRecord(Request $request, AuditLogger $audit, EmploymentRecord $record)
    {
        return $this->saveEmploymentRecord($request, $audit, $record);
    }

    public function submitEmploymentRecord(Request $request, AuditLogger $audit, EmploymentRecord $record)
    {
        $this->assertApprovedCompanyActor($request, $record->company_id, ['company_admin', 'hr_officer']);

        $old = $record->toArray();
        $record->update(['status' => 'pending_approval']);
        $audit->log('employment_record_submitted', $record, $old, $record->fresh()->toArray(), $record->company_id);

        return response()->json($record);
    }

    public function approveEmploymentRecord(Request $request, AuditLogger $audit, EmploymentRecord $record)
    {
        $this->assertApprovedCompanyActor($request, $record->company_id, ['company_admin']);

        $old = $record->toArray();
        $record->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'employee_visible_at' => now()]);
        $audit->log('employment_record_approved', $record, $old, $record->fresh()->toArray(), $record->company_id);

        return response()->json($record);
    }

    public function archiveEmploymentRecord(Request $request, AuditLogger $audit, EmploymentRecord $record)
    {
        $this->assertApprovedCompanyActor($request, $record->company_id, ['company_admin']);

        $old = $record->toArray();
        $record->update(['status' => 'archived']);
        $audit->log('employment_record_archived', $record, $old, $record->fresh()->toArray(), $record->company_id);

        return response()->json($record);
    }

    public function saveDisciplinaryRecord(Request $request, AuditLogger $audit, ?DisciplinaryRecord $record = null)
    {
        $data = $request->validate([
            'company_id' => ['required_without:id', 'integer', 'exists:companies,id'],
            'employee_id' => ['required_without:id', 'integer', 'exists:employees,id'],
            'employment_record_id' => ['nullable', 'integer', 'exists:employment_records,id'],
            'incident_date' => ['required', 'date'],
            'category' => ['required', 'in:attendance,policy_violation,safety,performance_process,misconduct,other'],
            'description' => ['required', 'string', 'min:20', 'max:4000'],
            'action_taken' => ['required', 'string', 'min:5', 'max:4000'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'employee_ack_status' => ['nullable', 'in:pending,acknowledged,declined,unavailable'],
            'employee_response' => ['nullable', 'string', 'max:4000'],
        ]);

        $this->rejectEmotionalLabels($data['description'].' '.$data['action_taken']);
        $companyId = $record?->company_id ?? $data['company_id'];
        $this->assertApprovedCompanyActor($request, $companyId, ['company_admin', 'hr_officer']);

        $old = $record?->toArray();
        $record = $record
            ? tap($record)->update($data)
            : DisciplinaryRecord::create([...$data, 'created_by' => $request->user()->id, 'status' => 'draft']);

        $audit->log($old ? 'disciplinary_record_updated' : 'disciplinary_record_created', $record, $old, $record->fresh()->toArray(), $companyId);

        return response()->json($record, $old ? 200 : 201);
    }

    public function createDisciplinaryRecord(Request $request, AuditLogger $audit)
    {
        return $this->saveDisciplinaryRecord($request, $audit);
    }

    public function updateDisciplinaryRecord(Request $request, AuditLogger $audit, DisciplinaryRecord $record)
    {
        return $this->saveDisciplinaryRecord($request, $audit, $record);
    }

    public function submitDisciplinaryRecord(Request $request, AuditLogger $audit, DisciplinaryRecord $record)
    {
        $this->assertApprovedCompanyActor($request, $record->company_id, ['company_admin', 'hr_officer']);

        if (in_array($record->severity, ['high', 'critical'], true)) {
            abort_unless(EvidenceFile::where('entity_type', 'disciplinary_record')->where('entity_id', $record->id)->exists(), 422, 'High and critical records require supporting evidence.');
        }

        $old = $record->toArray();
        $record->update(['status' => 'pending_approval']);
        $audit->log('disciplinary_record_submitted', $record, $old, $record->fresh()->toArray(), $record->company_id);

        return response()->json($record);
    }

    public function approveDisciplinaryRecord(Request $request, AuditLogger $audit, DisciplinaryRecord $record)
    {
        $this->assertApprovedCompanyActor($request, $record->company_id, ['company_admin']);

        $old = $record->toArray();
        $record->update(['status' => 'approved', 'approved_by' => $request->user()->id]);
        $audit->log('disciplinary_record_approved', $record, $old, $record->fresh()->toArray(), $record->company_id);

        return response()->json($record);
    }

    public function uploadEvidence(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'entity_type' => ['required', 'in:company,employment_record,disciplinary_record,dispute'],
            'entity_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'visibility' => ['nullable', 'in:private,employee_visible,report_visible'],
        ]);

        if (! empty($data['company_id'])) {
            $this->assertApprovedCompanyActor($request, $data['company_id'], ['company_admin', 'hr_officer']);
        }

        $file = $request->file('file');
        $path = $file->store('evidence', 'local');
        $evidence = EvidenceFile::create([
            'company_id' => $data['company_id'] ?? null,
            'uploaded_by' => $request->user()->id,
            'entity_type' => $data['entity_type'],
            'entity_id' => $data['entity_id'],
            'storage_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'sha256_hash' => hash_file('sha256', $file->getRealPath()),
            'visibility' => $data['visibility'] ?? 'private',
        ]);

        $audit->log('evidence_uploaded', $evidence, null, $evidence->toArray(), $data['company_id'] ?? null);

        return response()->json($evidence, 201);
    }

    public function createVerificationRequest(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'requesting_company_id' => ['required', 'integer', 'exists:companies,id'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_email' => ['required', 'email'],
            'applicant_phone' => ['nullable', 'string', 'max:50'],
            'purpose' => ['required', 'string', 'max:255'],
            'requested_categories' => ['required', 'array', 'min:1'],
            'requested_categories.*' => ['in:employment,reference,disciplinary_summary'],
        ]);

        $this->assertApprovedCompanyActor($request, $data['requesting_company_id'], ['company_admin', 'hr_officer', 'recruiter']);
        $employee = Employee::where('primary_email', $data['applicant_email'])->first();

        $verification = VerificationRequest::create([
            ...$data,
            'requester_user_id' => $request->user()->id,
            'employee_id' => $employee?->id,
            'status' => 'draft',
            'expires_at' => now()->addDays(30),
        ]);

        $audit->log('verification_request_created', $verification, null, $verification->toArray(), $data['requesting_company_id']);

        return response()->json($verification, 201);
    }

    public function sendConsent(Request $request, AuditLogger $audit, VerificationRequest $verificationRequest)
    {
        $this->assertApprovedCompanyActor($request, $verificationRequest->requesting_company_id, ['company_admin', 'hr_officer', 'recruiter']);
        abort_unless($verificationRequest->employee_id, 422, 'No matching employee profile found.');

        $consentRequest = ConsentRequest::create([
            'verification_request_id' => $verificationRequest->id,
            'employee_id' => $verificationRequest->employee_id,
            'requesting_company_id' => $verificationRequest->requesting_company_id,
            'purpose' => $verificationRequest->purpose,
            'requested_categories' => $verificationRequest->requested_categories,
            'expires_at' => now()->addDays(7),
            'status' => 'pending',
            'sent_at' => now(),
        ]);

        $verificationRequest->update(['status' => 'pending_consent']);
        $audit->log('consent_request_sent', $consentRequest, null, $consentRequest->toArray(), $verificationRequest->requesting_company_id);

        return response()->json($consentRequest, 201);
    }

    public function decideConsent(Request $request, AuditLogger $audit, ConsentRequest $consentRequest, string $decision)
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $employee->id === $consentRequest->employee_id, 403);
        abort_unless($consentRequest->status === 'pending' && $consentRequest->expires_at->isFuture(), 422, 'Consent request is not pending.');

        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $old = $consentRequest->toArray();
        $consentRequest->update(['status' => $status, 'responded_at' => now()]);
        $consent = null;

        if ($decision === 'approve') {
            $consent = Consent::create([
                'consent_request_id' => $consentRequest->id,
                'employee_id' => $consentRequest->employee_id,
                'requesting_company_id' => $consentRequest->requesting_company_id,
                'scope' => $consentRequest->requested_categories,
                'purpose' => $consentRequest->purpose,
                'approved_at' => now(),
                'expires_at' => now()->addDays(14),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        VerificationRequest::whereKey($consentRequest->verification_request_id)->update(['status' => $decision === 'approve' ? 'consent_approved' : 'consent_rejected']);
        $audit->log("consent_{$status}", $consentRequest, $old, $consentRequest->fresh()->toArray(), $consentRequest->requesting_company_id);

        return response()->json(['consent_request' => $consentRequest, 'consent' => $consent]);
    }

    public function approveConsent(Request $request, AuditLogger $audit, ConsentRequest $consentRequest)
    {
        return $this->decideConsent($request, $audit, $consentRequest, 'approve');
    }

    public function rejectConsent(Request $request, AuditLogger $audit, ConsentRequest $consentRequest)
    {
        return $this->decideConsent($request, $audit, $consentRequest, 'reject');
    }

    public function revokeConsent(Request $request, AuditLogger $audit, Consent $consent)
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $employee->id === $consent->employee_id, 403);

        $old = $consent->toArray();
        $consent->update(['revoked_at' => now()]);
        $audit->log('consent_revoked', $consent, $old, $consent->fresh()->toArray(), $consent->requesting_company_id);

        return response()->json($consent);
    }

    public function generateReport(Request $request, AuditLogger $audit, VerificationRequest $verificationRequest)
    {
        $this->assertApprovedCompanyActor($request, $verificationRequest->requesting_company_id, ['company_admin', 'hr_officer', 'recruiter']);
        $consent = $this->activeConsent($verificationRequest->employee_id, $verificationRequest->requesting_company_id);
        abort_unless($consent, 403, 'Active employee consent is required.');

        $payload = $this->buildReportPayload($verificationRequest->employee_id, $consent->scope);
        $payload['disclaimer'] = self::DISCLAIMER;
        $payload['scope'] = $consent->scope;
        $payload['generated_at'] = now()->toISOString();

        $report = Report::create([
            'verification_request_id' => $verificationRequest->id,
            'employee_id' => $verificationRequest->employee_id,
            'requesting_company_id' => $verificationRequest->requesting_company_id,
            'generated_by' => $request->user()->id,
            'type' => 'employment_verification',
            'payload' => $payload,
            'checksum' => hash('sha256', json_encode($payload)),
            'expires_at' => now()->addDays(14),
        ]);

        $verificationRequest->update(['status' => 'report_generated']);
        $audit->log('report_generated', $report, null, $report->toArray(), $verificationRequest->requesting_company_id);

        return response()->json($report, 201);
    }

    public function showReport(Request $request, AuditLogger $audit, Report $report)
    {
        $this->assertReportAccess($request, $report);

        DB::table('report_access_logs')->insert([
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
            'company_id' => $report->requesting_company_id,
            'action' => 'viewed',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'accessed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $audit->log('report_viewed', $report, null, null, $report->requesting_company_id);

        return response()->json($report);
    }

    public function downloadReport(Request $request, AuditLogger $audit, Report $report)
    {
        $this->assertReportAccess($request, $report);

        DB::table('report_access_logs')->insert([
            'report_id' => $report->id,
            'user_id' => $request->user()->id,
            'company_id' => $report->requesting_company_id,
            'action' => 'downloaded',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'accessed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $audit->log('report_downloaded', $report, null, null, $report->requesting_company_id);

        return response()->json([
            'filename' => "employment-verification-report-{$report->id}.json",
            'report' => $report,
        ]);
    }

    public function createDispute(Request $request, AuditLogger $audit)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'entity_type' => ['required', 'in:employment_record,disciplinary_record'],
            'entity_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        $record = $data['entity_type'] === 'employment_record'
            ? EmploymentRecord::findOrFail($data['entity_id'])
            : DisciplinaryRecord::findOrFail($data['entity_id']);
        abort_unless((int) $record->employee_id === (int) $employee->id, 403);

        $dispute = Dispute::create([
            'employee_id' => $employee->id,
            'company_id' => $record->company_id,
            'entity_type' => $data['entity_type'],
            'entity_id' => $record->id,
            'reason' => $data['reason'],
            'status' => 'submitted',
        ]);

        $record->update(['status' => 'disputed']);
        $audit->log('dispute_created', $dispute, null, $dispute->toArray(), $record->company_id);

        return response()->json($dispute, 201);
    }

    public function disputeEmploymentRecord(Request $request, AuditLogger $audit, EmploymentRecord $record)
    {
        $request->merge(['entity_type' => 'employment_record', 'entity_id' => $record->id]);

        return $this->createDispute($request, $audit);
    }

    public function disputeDisciplinaryRecord(Request $request, AuditLogger $audit, DisciplinaryRecord $record)
    {
        $request->merge(['entity_type' => 'disciplinary_record', 'entity_id' => $record->id]);

        return $this->createDispute($request, $audit);
    }

    public function listDisputes(Request $request)
    {
        $user = $request->user();
        if ($user->isPlatformAdmin()) {
            return response()->json(Dispute::latest()->paginate());
        }

        if ($employee = $user->employee) {
            return response()->json(Dispute::where('employee_id', $employee->id)->latest()->paginate());
        }

        $companyId = $this->primaryCompanyId($user);
        return response()->json(Dispute::where('company_id', $companyId)->latest()->paginate());
    }

    public function addDisputeMessage(Request $request, AuditLogger $audit, Dispute $dispute)
    {
        $this->assertDisputeAccess($request, $dispute);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $messageId = DB::table('dispute_messages')->insertGetId([
            'dispute_id' => $dispute->id,
            'sender_id' => $request->user()->id,
            'message' => $data['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $audit->log('dispute_message_added', 'dispute_message', null, ['id' => $messageId], $dispute->company_id);

        return response()->json(['id' => $messageId], 201);
    }

    public function resolveDispute(Request $request, AuditLogger $audit, Dispute $dispute)
    {
        $this->assertDisputeAccess($request, $dispute, true);

        $data = $request->validate([
            'status' => ['required', 'in:corrected,rejected,resolved'],
            'company_response' => ['required', 'string', 'max:4000'],
        ]);

        $old = $dispute->toArray();
        $dispute->update([
            'status' => $data['status'],
            'company_response' => $data['company_response'],
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        $audit->log('dispute_resolved', $dispute, $old, $dispute->fresh()->toArray(), $dispute->company_id);

        return response()->json($dispute);
    }

    public function auditLogs(Request $request)
    {
        abort_unless($request->user()->isPlatformAdmin(), 403);

        return response()->json(DB::table('audit_logs')->latest('created_at')->paginate());
    }

    public function myAccessHistory(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        return response()->json(
            DB::table('report_access_logs')
                ->join('reports', 'reports.id', '=', 'report_access_logs.report_id')
                ->where('reports.employee_id', $employee->id)
                ->select('report_access_logs.*')
                ->latest('accessed_at')
                ->get()
        );
    }

    private function assertApprovedCompanyActor(Request $request, int $companyId, array $roles): void
    {
        $company = Company::findOrFail($companyId);
        abort_unless($company->status === 'approved' || $request->user()->isPlatformAdmin(), 403, 'Company must be approved.');
        abort_unless($request->user()->isPlatformAdmin() || $this->hasAnyRole($request->user(), $roles, $companyId), 403);
    }

    private function hasAnyRole(User $user, array $roles, ?int $companyId = null): bool
    {
        foreach ($roles as $role) {
            if ($user->hasRole($role, $companyId)) {
                return true;
            }
        }

        return false;
    }

    private function primaryCompanyId(User $user): ?int
    {
        return $user->companyUsers()->whereNotIn('role', ['platform_admin', 'employee'])->value('company_id');
    }

    private function activeConsent(?int $employeeId, ?int $companyId): ?Consent
    {
        if (! $employeeId || ! $companyId) {
            return null;
        }

        return Consent::where('employee_id', $employeeId)
            ->where('requesting_company_id', $companyId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();
    }

    private function assertReportAccess(Request $request, Report $report): void
    {
        abort_unless(! $report->expires_at || $report->expires_at->isFuture(), 403, 'Report access has expired.');

        if ($request->user()->isPlatformAdmin()) {
            return;
        }

        if ($request->user()->employee?->id === $report->employee_id) {
            return;
        }

        abort_unless($this->activeConsent($report->employee_id, $report->requesting_company_id), 403, 'Active employee consent is required.');
        abort_unless($this->hasAnyRole($request->user(), ['company_admin', 'hr_officer', 'recruiter'], $report->requesting_company_id), 403);
    }

    private function buildReportPayload(int $employeeId, array $scope): array
    {
        $employee = Employee::findOrFail($employeeId);
        $payload = ['employee' => $employee->only(['id', 'full_name', 'primary_email', 'identity_status'])];

        if (in_array('employment', $scope, true) || in_array('reference', $scope, true)) {
            $payload['employment_records'] = EmploymentRecord::where('employee_id', $employeeId)
                ->whereIn('status', ['approved', 'disputed', 'corrected'])
                ->get();
        }

        if (in_array('disciplinary_summary', $scope, true)) {
            $payload['disciplinary_summary'] = DisciplinaryRecord::where('employee_id', $employeeId)
                ->whereIn('status', ['approved', 'disputed', 'resolved'])
                ->get(['id', 'incident_date', 'category', 'action_taken', 'severity', 'status']);
        }

        return $payload;
    }

    private function assertDisputeAccess(Request $request, Dispute $dispute, bool $resolver = false): void
    {
        $user = $request->user();
        $allowed = $user->isPlatformAdmin()
            || ($user->employee?->id === $dispute->employee_id && ! $resolver)
            || $this->hasAnyRole($user, ['company_admin', 'hr_officer'], $dispute->company_id);

        abort_unless($allowed, 403);
    }

    private function rejectEmotionalLabels(string $text): void
    {
        $blocked = ['lazy', 'dishonest', 'bad person', 'do not hire', 'blacklist'];
        foreach ($blocked as $word) {
            abort_if(str_contains(strtolower($text), $word), 422, "Unsupported or emotional label is not allowed: {$word}");
        }
    }
}
