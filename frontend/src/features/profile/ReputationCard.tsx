import { useTranslation } from 'react-i18next'
import { Card } from '../../components/ui'
import type { Reputation } from '../../lib/types'

const LINES = ['base', 'tests_validated', 'tests_with_reports', 'months', 'abandons', 'disputes_lost'] as const

/**
 * Note de réputation (Q16) : calculée automatiquement selon une formule publique, affichée avec son détail
 * pour que chacun puisse la vérifier. Envoyer un rapport de bug ne la fait jamais baisser.
 */
export default function ReputationCard({ reputation }: { reputation: Reputation }) {
  const { t } = useTranslation()
  return (
    <Card className="space-y-3">
      <div className="flex items-baseline justify-between gap-2">
        <h2 className="text-lg font-semibold">{t('reputation.title')}</h2>
        <p className="text-3xl font-semibold text-brand-800">
          {reputation.score}<span className="text-base font-normal text-slate-500"> / 100</span>
        </p>
      </div>
      <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100" role="meter" aria-valuemin={0} aria-valuemax={100} aria-valuenow={reputation.score} aria-label={t('reputation.title')}>
        <div className="h-full rounded-full bg-brand-700" style={{ width: `${reputation.score}%` }} />
      </div>
      <table className="w-full text-sm">
        <caption className="sr-only">{t('reputation.detail')}</caption>
        <tbody>
          {LINES.map((key) => (
            <tr key={key} className="border-t border-slate-100">
              <th scope="row" className="py-1 text-left font-normal text-slate-600">
                {key === 'base' ? t('reputation.lines.base') : t(`reputation.lines.${key}`, { count: reputation.counts[key] })}
              </th>
              <td className={`py-1 text-right font-medium ${reputation.points[key] < 0 ? 'text-red-700' : 'text-slate-900'}`}>
                {reputation.points[key] > 0 && key !== 'base' ? '+' : ''}{reputation.points[key]}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      <p className="text-xs text-slate-500">{t('reputation.formula')}</p>
    </Card>
  )
}
