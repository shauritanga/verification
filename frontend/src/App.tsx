import { useMemo, useState } from 'react'
import {
  Activity,
  Building2,
  CheckCircle2,
  ClipboardCheck,
  FileText,
  History,
  LockKeyhole,
  ShieldCheck,
  UserCheck,
} from 'lucide-react'
import { useQuery } from '@tanstack/react-query'
import './App.css'

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1'

type Role = 'platform_admin' | 'company_admin' | 'hr_officer' | 'employee' | 'recruiter'

type UserPayload = {
  id: number
  name: string
  email: string
  roles: Role[]
  employee_id?: number
}

async function api<T>(path: string): Promise<T> {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })

  if (!response.ok) {
    throw new Error(`Request failed with ${response.status}`)
  }

  return response.json()
}

const dashboardCards = [
  { label: 'Pending consent', value: '12', icon: LockKeyhole },
  { label: 'Approved reports', value: '38', icon: FileText },
  { label: 'Open disputes', value: '5', icon: ClipboardCheck },
  { label: 'Audit events today', value: '146', icon: History },
]

const workflows = [
  {
    title: 'Company verification',
    description: 'Admin reviews business identity, registration documents, and abuse history before the company can submit records.',
    icon: Building2,
  },
  {
    title: 'Evidence-based records',
    description: 'HR can draft records, but sensitive or negative items require company admin approval and supporting evidence.',
    icon: ShieldCheck,
  },
  {
    title: 'Employee consent',
    description: 'Recruiters only receive scoped report access after the applicant approves purpose, categories, and expiry.',
    icon: UserCheck,
  },
  {
    title: 'Disputes and correction',
    description: 'Employees can dispute records, add context, and keep disputed status visible in every report.',
    icon: CheckCircle2,
  },
]

const roleViews: Record<Role, { title: string; actions: string[]; tableTitle: string }> = {
  platform_admin: {
    title: 'Platform admin dashboard',
    actions: ['Review pending companies', 'Resolve escalated disputes', 'Inspect audit logs', 'Tune retention policies'],
    tableTitle: 'Recent platform activity',
  },
  company_admin: {
    title: 'Company dashboard',
    actions: ['Approve HR records', 'Invite HR officers', 'Respond to disputes', 'Review company activity'],
    tableTitle: 'Company record queue',
  },
  hr_officer: {
    title: 'HR officer workspace',
    actions: ['Create employment record', 'Upload evidence', 'Draft incident record', 'Respond to reference request'],
    tableTitle: 'My submitted records',
  },
  employee: {
    title: 'Employee dashboard',
    actions: ['Review my records', 'Approve consent request', 'Dispute incorrect record', 'Download my report'],
    tableTitle: 'My access history',
  },
  recruiter: {
    title: 'Recruiter dashboard',
    actions: ['Create verification request', 'Track pending consent', 'View approved report', 'Download expiring report'],
    tableTitle: 'Verification requests',
  },
}

function App() {
  const [selectedRole, setSelectedRole] = useState<Role>('platform_admin')
  const { data: me } = useQuery({
    queryKey: ['me'],
    queryFn: () => api<{ user: UserPayload }>('/me'),
    retry: false,
  })
  const { data: dashboard } = useQuery({
    queryKey: ['dashboard'],
    queryFn: () => api<Record<string, unknown>>('/dashboard'),
    retry: false,
  })

  const roleView = roleViews[selectedRole]
  const visibleMetricCards = useMemo(() => {
    if (!dashboard) return dashboardCards

    return Object.entries(dashboard)
      .filter(([, value]) => typeof value === 'number')
      .slice(0, 4)
      .map(([label, value], index) => ({
        label: label.replaceAll('_', ' '),
        value: String(value),
        icon: dashboardCards[index]?.icon ?? Activity,
      }))
  }, [dashboard])

  return (
    <main className="shell">
      <aside className="sidebar">
        <div className="brand">
          <ShieldCheck size={28} />
          <div>
            <strong>VeriConsent</strong>
            <span>Employment verification</span>
          </div>
        </div>

        <nav className="roleNav" aria-label="Role views">
          {(Object.keys(roleViews) as Role[]).map((role) => (
            <button
              key={role}
              type="button"
              className={role === selectedRole ? 'active' : ''}
              onClick={() => setSelectedRole(role)}
            >
              {role.replace('_', ' ')}
            </button>
          ))}
        </nav>
      </aside>

      <section className="workspace">
        <header className="topbar">
          <div>
            <p className="eyebrow">Consent-first verification platform</p>
            <h1>{roleView.title}</h1>
          </div>
          <div className="sessionBox">
            <span>{me?.user?.name ?? 'Not signed in'}</span>
            <small>{me?.user?.email ?? 'Use seeded accounts to test the API'}</small>
          </div>
        </header>

        <section className="metrics" aria-label="Dashboard metrics">
          {visibleMetricCards.map(({ label, value, icon: Icon }) => (
            <article className="metric" key={label}>
              <Icon size={20} />
              <span>{label}</span>
              <strong>{value}</strong>
            </article>
          ))}
        </section>

        <section className="split">
          <div className="panel">
            <div className="panelHeader">
              <h2>Primary actions</h2>
              <span>Role scoped</span>
            </div>
            <div className="actions">
              {roleView.actions.map((action) => (
                <button type="button" key={action}>
                  {action}
                </button>
              ))}
            </div>
          </div>

          <div className="panel">
            <div className="panelHeader">
              <h2>Compliance guardrails</h2>
              <span>Always enforced</span>
            </div>
            <ul className="guardrails">
              <li>No report access without active employee consent.</li>
              <li>No anonymous negative reporting or do-not-hire labels.</li>
              <li>Disputed records remain clearly marked in reports.</li>
              <li>Every sensitive action is captured in audit logs.</li>
            </ul>
          </div>
        </section>

        <section className="workflowGrid">
          {workflows.map(({ title, description, icon: Icon }) => (
            <article className="workflow" key={title}>
              <Icon size={22} />
              <h3>{title}</h3>
              <p>{description}</p>
            </article>
          ))}
        </section>

        <section className="panel">
          <div className="panelHeader">
            <h2>{roleView.tableTitle}</h2>
            <span>Sample MVP queue</span>
          </div>
          <div className="table">
            {['Company approval', 'Consent request', 'Disputed record', 'Report download'].map((item, index) => (
              <div className="row" key={item}>
                <span>{item}</span>
                <strong>{['Pending', 'Awaiting applicant', 'Under review', 'Logged'][index]}</strong>
                <small>{['2h ago', 'Today', 'Yesterday', 'May 17'][index]}</small>
              </div>
            ))}
          </div>
        </section>

        <footer>
          This platform verifies factual employment information only. It does not make hiring recommendations or automated decisions.
        </footer>
      </section>
    </main>
  )
}

export default App
