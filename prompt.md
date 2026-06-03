You are a senior software architect, product manager, legal-aware system designer, and full-stack engineer.

I want to build a professional **Consent-Based Employment Verification and Reference Checking Platform**.

The system should allow a new employer to verify an applicant’s previous employment history and relevant HR records from previous employers, but it must NOT work as an illegal employee blacklist. The system must be privacy-focused, consent-based, auditable, fair to employees, and safe for companies to use.

## Main Goal

Design and implement a platform where:

1. Verified companies can register.
2. Employers can submit verified employment records for their past/current employees.
3. A new employer can request access to an applicant’s employment verification report.
4. The applicant/employee must approve access before any private report is shared.
5. The employee can view their records, dispute incorrect information, and add explanations.
6. Previous employers can provide factual, evidence-based records only.
7. The system keeps full audit logs of all actions.
8. The platform admin can review company registrations, disputes, abuse reports, and suspicious activity.

## Very Important Principle

Do not design this as a “bad employee blacklist.”

Avoid:
- Anonymous negative reports
- Public employee records
- “Do not hire” labels
- Unverified accusations
- Emotional comments like “lazy”, “dishonest”, “bad person”
- Sharing records without employee consent
- Automatic hiring decisions
- Permanent damaging records without retention policy

Instead, design it as a responsible employment verification and reference-checking platform.

## User Roles

Design the system with these roles:

### 1. Platform Admin
Can:
- Approve/reject company registrations
- Manage all users and companies
- Review flagged records
- Review employee disputes
- Suspend abusive companies
- View audit logs
- Configure system policies
- Manage report templates

### 2. Company Admin
Can:
- Manage company profile
- Invite HR officers
- Submit employment records
- Approve HR-submitted records
- Respond to verification requests
- View company activity logs

### 3. HR Officer
Can:
- Create employee employment records
- Add disciplinary or exit records
- Upload supporting evidence
- Respond to reference requests
- View only records related to their company

### 4. Employee / Applicant
Can:
- Create or verify their identity
- View records linked to them
- Approve or reject access requests
- See who accessed their report
- Dispute incorrect records
- Add explanation/comment to disputed records
- Download their own report

### 5. New Employer / Recruiter
Can:
- Request verification for an applicant
- Access report only after applicant consent
- View report status
- Download approved reports
- See whether records are verified, disputed, or pending

## Core Modules

Design the following modules in detail.

### 1. Authentication and Authorization
Requirements:
- Secure login and registration
- Role-based access control
- Company-based data isolation
- Multi-factor authentication option
- Password reset
- Email verification
- Session management
- Admin impersonation should be avoided or heavily audited

### 2. Company Verification
Requirements:
- Company registration
- Business license upload
- Tax identification number/business registration number
- Company address
- Company contact person
- Platform admin approval
- Company status:
  - pending
  - approved
  - rejected
  - suspended

### 3. Employee Identity Management
Requirements:
- Employee profile
- Full name
- Date of birth
- National ID/passport number
- Phone number
- Email
- Optional profile photo
- Identity verification status
- Duplicate detection to avoid multiple records for the same employee

### 4. Employment Records
Requirements:
- Company
- Employee
- Job title
- Department
- Employment type
- Start date
- End date
- Current employment status
- Reason for leaving
- Rehire eligibility
- Record status:
  - draft
  - pending approval
  - approved
  - disputed
  - corrected
  - archived
- Supporting documents
- Approval workflow by company admin

### 5. Disciplinary and Incident Records
Requirements:
- Must be factual and evidence-based
- Incident date
- Incident category
- Description
- Action taken
- Supporting documents
- Employee acknowledgement status
- Employee response/comment
- HR officer who created it
- Company admin who approved it
- Record severity level, but avoid emotional labels
- Record status:
  - draft
  - approved
  - disputed
  - resolved
  - removed

Important:
The system should prevent unsupported accusations. Include validation rules and moderation workflow.

### 6. Consent Management
Requirements:
- New employer requests report access
- Employee receives notification
- Employee can approve or reject
- Consent must include:
  - requesting company
  - purpose
  - requested data categories
  - expiry date
  - timestamp
- Access expires automatically after a defined period
- Employee can revoke access where legally allowed
- Every consent decision must be logged

### 7. Verification Request Workflow
Workflow:
1. New employer enters applicant details.
2. System checks for matching employee profile.
3. System sends consent request to applicant.
4. Applicant approves or rejects.
5. If approved, report is generated.
6. New employer views/downloads report.
7. Report access expires after configured period.
8. Audit logs store every step.

### 8. Employee Dispute Workflow
Requirements:
- Employee can dispute any record.
- Employee must provide reason.
- Company receives dispute notification.
- Company can:
  - confirm record
  - correct record
  - remove record
- Platform admin can intervene.
- Dispute status:
  - submitted
  - under review
  - corrected
  - rejected
  - resolved
- Report must clearly show if a record is disputed.

### 9. Reports
Design report types:
- Employment verification report
- Reference report
- Disciplinary summary report
- Access history report
- Company activity report
- Dispute resolution report

Report should include:
- Applicant identity
- Verified employment history
- Previous employers
- Job titles
- Employment dates
- Exit reason
- Rehire eligibility
- Disputed records clearly marked
- Disclaimer that the system does not make hiring decisions

### 10. Audit Trail
Every sensitive action must be logged:
- Login
- Failed login
- Record creation
- Record update
- Record approval
- Record deletion/archive
- Consent approval/rejection
- Report access
- Report download
- Dispute creation
- Dispute resolution
- Company suspension
- Admin action

Audit log fields:
- actor_id
- actor_role
- company_id
- action
- entity_type
- entity_id
- old_value
- new_value
- ip_address
- user_agent
- timestamp

### 11. Notifications
Include:
- Email notifications
- In-app notifications
- Optional SMS notifications

Trigger notifications for:
- Company registration approval/rejection
- Consent request
- Consent approved/rejected
- Report viewed
- Record disputed
- Dispute resolved
- Access expiry
- Suspicious activity

### 12. Legal, Privacy, and Compliance Features
The system must include:
- Privacy policy acceptance
- Terms of service acceptance
- Data processing agreement for companies
- Employee consent records
- Right to access personal data
- Right to request correction
- Data retention policy
- Data export
- Data deletion/archive request workflow
- Purpose limitation
- Access limitation
- Encryption at rest and in transit
- Strong audit logs
- Disclaimer against automated hiring decisions

### 13. Data Retention
Design configurable retention rules:
- Employment records retention period
- Disciplinary records retention period
- Consent logs retention period
- Audit logs retention period
- Archived records policy
- Automatic retention review jobs

### 14. Admin Dashboard
Dashboard should show:
- Total companies
- Pending company approvals
- Total employees
- Total verification requests
- Pending disputes
- Flagged records
- Recent audit logs
- Suspended companies
- Consent approval/rejection trends

### 15. Company Dashboard
Dashboard should show:
- Employee records created
- Pending approvals
- Verification requests received
- Disputed records
- HR officer activity
- Recent company audit logs

### 16. Employee Dashboard
Dashboard should show:
- My employment records
- Pending consent requests
- Who accessed my records
- Disputed records
- Resolved disputes
- Download my data/report

### 17. Recruiter Dashboard
Dashboard should show:
- Verification requests sent
- Pending applicant consent
- Approved reports
- Rejected requests
- Expired access
- Downloaded reports

## Technical Requirements

Design the system using a modern full-stack architecture.

Preferred stack:
- Backend: Laravel REST API,
- Frontend: React with tanstack
- Database: PostgreSQL
- Authentication: secure JWT/session-based auth
- Storage: local/S3-compatible object storage for evidence files
- Queue system for notifications and background jobs
- notifications: FCM
- Email service integration
- Optional SMS integration
- CI/CD-ready structure

## Database Design

Provide a complete database schema with tables, fields, relationships, indexes, and constraints.

Required tables:
- users
- roles
- permissions
- companies
- company_users
- employees
- employee_identities
- employment_records
- disciplinary_records
- evidence_files
- verification_requests
- consent_requests
- consents
- disputes
- dispute_messages
- reports
- report_access_logs
- notifications
- audit_logs
- system_settings
- data_retention_policies

Include:
- Primary keys
- Foreign keys
- Unique constraints
- Indexes
- Soft deletes where appropriate
- Created/updated timestamps
- Status enums

## Security Requirements

Include:
- Role-based access control
- Company tenant isolation
- Input validation
- File upload validation
- Malware scanning placeholder
- Rate limiting
- Brute-force protection
- Encryption for sensitive fields
- Secure password hashing
- Audit logging
- Access expiry
- Signed report URLs
- Protection against IDOR
- Protection against SQL injection
- Protection against XSS and CSRF
- Backup and disaster recovery plan

## API Design

Provide REST or GraphQL API endpoints for:

Authentication:
- register
- login
- logout
- forgot password
- reset password
- verify email

Company:
- create company
- submit company verification
- approve/reject company
- suspend company
- invite company user

Employee:
- create profile
- verify identity
- view own records
- request correction
- download personal report

Employment Records:
- create
- update
- submit for approval
- approve
- archive
- dispute

Disciplinary Records:
- create
- update
- approve
- dispute
- resolve

Verification:
- create verification request
- send consent request
- approve consent
- reject consent
- generate report
- view report
- download report

Disputes:
- create dispute
- add dispute message
- assign reviewer
- resolve dispute

Audit:
- list audit logs
- filter audit logs
- export audit logs

## UI/UX Requirements

Design clean, professional screens for:

Public:
- Landing page
- Pricing page
- Login
- Register
- Privacy policy
- Terms of service

Platform Admin:
- Admin dashboard
- Company approval page
- Company details page
- Disputes page
- Audit logs page
- System settings page

Company:
- Company dashboard
- Employee records page
- Add employment record form
- Add disciplinary record form
- Evidence upload page
- Pending approvals page
- Verification requests page

Employee:
- Employee dashboard
- My records page
- Consent requests page
- Dispute record page
- Access history page
- Download my report page

Recruiter:
- Recruiter dashboard
- New verification request page
- Pending requests page
- Approved reports page
- Report viewer page

## Business Rules

Implement these rules:

1. No employer can access records without employee consent.
2. Only verified companies can submit records.
3. HR-submitted negative records require company admin approval.
4. Disputed records must be clearly marked in reports.
5. Anonymous negative reporting is not allowed.
6. Employers cannot edit records from other companies.
7. Employees cannot delete employer records, but they can dispute them.
8. Platform admin actions must be audited.
9. Access to reports must expire.
10. Reports must include legal disclaimer.
11. All evidence files must be access-controlled.
12. Deleted sensitive records should be archived, not permanently removed immediately.
13. The system must not automatically recommend hiring or rejection.

## Report Disclaimer

Every report should include a disclaimer similar to:

“This report is provided for employment verification and reference-checking purposes only. The platform does not make hiring decisions, does not recommend approval or rejection of any applicant, and does not guarantee future employee performance. Employers must make independent hiring decisions in compliance with applicable employment, privacy, and anti-discrimination laws.”

## Deliverables I Want

Provide the following:

1. Full system architecture
2. User roles and permissions matrix
3. Complete database schema
4. Main workflows
5. API endpoint design
6. UI page structure
7. Security design
8. Privacy and compliance design
9. Audit logging strategy
10. Notification strategy
11. Report generation strategy
12. Data retention strategy
13. Development roadmap
14. MVP scope
15. Future enhancements
16. Risks and mitigations
17. Suggested folder structure
18. Example backend code
19. Example frontend pages/components
20. Example database migrations
21. Example seed data
22. Testing strategy
23. Deployment strategy using Docker
24. Production readiness checklist

## MVP Scope

For the first version, prioritize:

- Company registration and approval
- User authentication
- Role-based access
- Employee profile management
- Employment record creation
- Evidence upload
- Verification request
- Employee consent approval/rejection
- Report generation
- Employee dispute flow
- Audit logs
- Admin dashboard
- Company dashboard
- Employee dashboard
- Recruiter dashboard

## Future Features

Suggest future features such as:

- Digital identity verification integration
- E-signature for consent
- SMS/WhatsApp notifications
- Advanced analytics
- API for enterprise HR systems
- Bulk employee import
- Risk scoring only if legally reviewed
- Integration with government/company registries
- AI-assisted document review, but not automated hiring decisions

## Output Format

Give the answer in a professional software engineering format with clear headings, tables, diagrams where useful, and implementation-ready details.

Start by explaining the safest product positioning, then provide the full technical design. Although the backend is REST API but the whole system must be hosted as monolithic system