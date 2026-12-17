import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react'
import { forwardRef, useId } from 'react'

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <div className={`rounded-2xl border border-slate-200 bg-white p-6 shadow-sm ${className}`}>{children}</div>
}

export function Alert({ kind = 'error', children }: { kind?: 'error' | 'success' | 'info'; children: ReactNode }) {
  const styles = {
    error: 'border-red-200 bg-red-50 text-red-800',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    info: 'border-sky-200 bg-sky-50 text-sky-800',
  }[kind]
  return (
    <div role={kind === 'error' ? 'alert' : 'status'} className={`rounded-lg border px-4 py-3 text-sm ${styles}`}>
      {children}
    </div>
  )
}

export function Button({
  variant = 'primary',
  className = '',
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'secondary' | 'danger' }) {
  const styles = {
    primary: 'bg-brand-700 text-white hover:bg-brand-800',
    secondary: 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
    danger: 'bg-red-600 text-white hover:bg-red-700',
  }[variant]
  return (
    <button
      className={`inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 disabled:opacity-50 ${styles} ${className}`}
      {...props}
    />
  )
}

interface FieldProps {
  label: string
  error?: string
  help?: string
}

const inputClass =
  'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600 aria-[invalid=true]:border-red-500'

function FieldWrapper({ id, label, error, help, children }: FieldProps & { id: string; children: ReactNode }) {
  return (
    <div>
      <label htmlFor={id} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      {children}
      {help && !error && (
        <p id={`${id}-help`} className="mt-1 text-xs text-slate-500">
          {help}
        </p>
      )}
      {error && (
        <p id={`${id}-error`} className="mt-1 text-xs text-red-600">
          {error}
        </p>
      )}
    </div>
  )
}

function describedBy(id: string, error?: string, help?: string) {
  return error ? `${id}-error` : help ? `${id}-help` : undefined
}

export const TextField = forwardRef<HTMLInputElement, FieldProps & InputHTMLAttributes<HTMLInputElement>>(
  function TextField({ label, error, help, ...props }, ref) {
    const id = useId()
    return (
      <FieldWrapper id={id} label={label} error={error} help={help}>
        <input
          ref={ref}
          id={id}
          aria-invalid={!!error}
          aria-describedby={describedBy(id, error, help)}
          className={inputClass}
          {...props}
        />
      </FieldWrapper>
    )
  },
)

export const TextArea = forwardRef<HTMLTextAreaElement, FieldProps & TextareaHTMLAttributes<HTMLTextAreaElement>>(
  function TextArea({ label, error, help, ...props }, ref) {
    const id = useId()
    return (
      <FieldWrapper id={id} label={label} error={error} help={help}>
        <textarea
          ref={ref}
          id={id}
          aria-invalid={!!error}
          aria-describedby={describedBy(id, error, help)}
          className={inputClass}
          rows={4}
          {...props}
        />
      </FieldWrapper>
    )
  },
)

export const SelectField = forwardRef<HTMLSelectElement, FieldProps & SelectHTMLAttributes<HTMLSelectElement>>(
  function SelectField({ label, error, help, children, ...props }, ref) {
    const id = useId()
    return (
      <FieldWrapper id={id} label={label} error={error} help={help}>
        <select
          ref={ref}
          id={id}
          aria-invalid={!!error}
          aria-describedby={describedBy(id, error, help)}
          className={inputClass}
          {...props}
        >
          {children}
        </select>
      </FieldWrapper>
    )
  },
)

export const Checkbox = forwardRef<HTMLInputElement, { label: ReactNode; error?: string } & InputHTMLAttributes<HTMLInputElement>>(
  function Checkbox({ label, error, ...props }, ref) {
    const id = useId()
    return (
      <div>
        <div className="flex items-start gap-2">
          <input
            ref={ref}
            id={id}
            type="checkbox"
            aria-invalid={!!error}
            className="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-700"
            {...props}
          />
          <label htmlFor={id} className="text-sm text-slate-700">
            {label}
          </label>
        </div>
        {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
      </div>
    )
  },
)

const statusStyles: Record<string, string> = {
  draft: 'bg-slate-100 text-slate-700',
  pending_moderation: 'bg-amber-100 text-amber-800',
  published: 'bg-emerald-100 text-emerald-800',
  recruitment_full: 'bg-sky-100 text-sky-800',
  in_progress: 'bg-indigo-100 text-indigo-800',
  completed: 'bg-slate-200 text-slate-800',
  suspended: 'bg-red-100 text-red-800',
  archived: 'bg-slate-100 text-slate-500',
  candidate_pending: 'bg-amber-100 text-amber-800',
  candidate_waitlisted: 'bg-sky-100 text-sky-800',
  candidate_selected: 'bg-emerald-100 text-emerald-800',
  candidate_console_added: 'bg-emerald-100 text-emerald-800',
  candidate_link_sent: 'bg-indigo-100 text-indigo-800',
  candidate_rejected: 'bg-red-100 text-red-800',
  candidate_withdrawn: 'bg-slate-100 text-slate-500',
  participation_not_started: 'bg-slate-100 text-slate-700',
  participation_started: 'bg-indigo-100 text-indigo-800',
  participation_feedback_submitted: 'bg-indigo-100 text-indigo-800',
  participation_completed: 'bg-sky-100 text-sky-800',
  participation_validated: 'bg-emerald-100 text-emerald-800',
  participation_disputed: 'bg-red-100 text-red-800',
  participation_abandoned: 'bg-slate-100 text-slate-500',
  participation_rejected: 'bg-red-100 text-red-800',
  reward_announced: 'bg-slate-100 text-slate-700',
  reward_due: 'bg-amber-100 text-amber-800',
  reward_paid_declared: 'bg-sky-100 text-sky-800',
  reward_received: 'bg-emerald-100 text-emerald-800',
  reward_contested: 'bg-red-100 text-red-800',
  reward_cancelled: 'bg-slate-100 text-slate-500',
  dispute_open: 'bg-red-100 text-red-800',
  dispute_resolved: 'bg-emerald-100 text-emerald-800',
  dispute_withdrawn: 'bg-slate-100 text-slate-500',
  account_active: 'bg-emerald-100 text-emerald-800',
  account_suspended: 'bg-amber-100 text-amber-800',
  account_banned: 'bg-red-100 text-red-800',
  report_open: 'bg-amber-100 text-amber-800',
  report_resolved: 'bg-emerald-100 text-emerald-800',
  report_dismissed: 'bg-slate-100 text-slate-500',
}

export function Badge({ children, tone = 'bg-slate-100 text-slate-700' }: { children: ReactNode; tone?: string }) {
  return <span className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${tone}`}>{children}</span>
}

export function StatusBadge({ status, label }: { status: string; label: string }) {
  return <Badge tone={statusStyles[status]}>{label}</Badge>
}

export function AppIcon({ url, name, size = 48 }: { url: string | null; name: string; size?: number }) {
  if (url) return <img src={url} alt="" width={size} height={size} className="shrink-0 rounded-xl border border-slate-200 object-cover" style={{ width: size, height: size }} />
  return (
    <span
      aria-hidden="true"
      className="flex shrink-0 items-center justify-center rounded-xl bg-brand-50 font-semibold text-brand-800"
      style={{ width: size, height: size, fontSize: size / 2.5 }}
    >
      {name.slice(0, 1).toUpperCase()}
    </span>
  )
}

export function Spinner({ label }: { label: string }) {
  return <p role="status" className="py-6 text-sm text-slate-500">{label}</p>
}
