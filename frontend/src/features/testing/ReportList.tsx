import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { AttachmentList } from '../../components/Attachments'
import { formatDate } from '../../lib/format'
import type { TestReport } from '../../lib/types'

/** Rapports d'un testeur, avec la réponse éventuelle du développeur. Texte brut uniquement (aucun HTML interprété). */
export default function ReportList({ reports, renderActions }: { reports: TestReport[]; renderActions?: (report: TestReport) => ReactNode }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  if (reports.length === 0) return <p className="text-sm text-slate-600">{t('testing.reports_empty')}</p>
  const fields = ['features_tested', 'steps', 'expected', 'actual', 'suggestions'] as const
  return (
    <ul className="space-y-2">
      {reports.map((r) => (
        <li key={r.id} className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
          <p className="text-xs text-slate-500">
            <strong className="text-slate-700">{t(`testing.report_types.${r.type}`)}</strong> · {formatDate(r.created_at, locale)}
            {r.handled_at && ` · ${t('testing.report_handled')}`}
          </p>
          <p className="mt-1 whitespace-pre-line text-slate-800">{r.description}</p>
          {fields.map((f) => r[f] && (
            <p key={f} className="mt-1 whitespace-pre-line text-xs text-slate-600"><strong>{t(`testing.report_fields.${f}`)} :</strong> {r[f]}</p>
          ))}
          {r.developer_reply && (
            <p className="mt-2 whitespace-pre-line border-l-2 border-brand-600 pl-2 text-xs text-slate-700"><strong>{t('testing.developer_reply')} :</strong> {r.developer_reply}</p>
          )}
          <AttachmentList attachments={r.attachments ?? []} />
          {renderActions?.(r)}
        </li>
      ))}
    </ul>
  )
}
