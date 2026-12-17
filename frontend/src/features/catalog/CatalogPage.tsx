import { useMemo, useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { useSearchParams } from 'react-router'
import { Alert, Button, Spinner } from '../../components/ui'
import { countryOptions } from '../../lib/countries'
import CampaignCard from './CampaignCard'
import { useCatalog, useCategories } from './queries'

const FILTERS = ['q', 'platform', 'category', 'country', 'reward', 'open', 'sort'] as const

const selectClass = 'min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm'

/** Catalogue public : les filtres vivent dans l'adresse (partageable, bouton retour du navigateur). */
export default function CatalogPage() {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const [params, setParams] = useSearchParams()
  const [q, setQ] = useState(params.get('q') ?? '')
  const categories = useCategories()
  const countries = useMemo(() => countryOptions(locale), [locale])

  const apiSearch = useMemo(() => {
    const out = new URLSearchParams()
    for (const key of [...FILTERS, 'page'] as const) {
      const value = params.get(key)
      if (value) out.set(key, value)
    }
    return out.toString()
  }, [params])
  const catalog = useCatalog(apiSearch)

  const update = (changes: Record<string, string | null>) => {
    const next = new URLSearchParams(params)
    for (const [key, value] of Object.entries(changes)) {
      if (value) next.set(key, value)
      else next.delete(key)
    }
    if (!('page' in changes)) next.delete('page') // un nouveau filtre revient à la première page
    setParams(next)
  }

  const onSearch = (e: FormEvent) => {
    e.preventDefault()
    update({ q: q.trim() || null })
  }

  const meta = catalog.data?.meta
  const items = catalog.data?.data ?? []
  const hasFilters = FILTERS.some((key) => params.get(key))

  return (
    <div className="space-y-6">
      {params.get('deleted') === '1' && <Alert kind="success">{t('account.deleted')}</Alert>}
      <section className="rounded-2xl bg-brand-700 px-6 py-8 text-white">
        <h1 className="text-2xl font-semibold sm:text-3xl">{t('catalog.title')}</h1>
        <p className="mt-2 max-w-xl text-brand-50">{t('app.tagline')}</p>
        <form onSubmit={onSearch} role="search" className="mt-5 flex max-w-xl gap-2">
          <label htmlFor="catalog-q" className="sr-only">{t('catalog.search')}</label>
          <input
            id="catalog-q"
            type="search"
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder={t('catalog.search')}
            maxLength={100}
            className="min-w-0 flex-1 rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-500"
          />
          <Button type="submit" variant="secondary">{t('catalog.search_button')}</Button>
        </form>
      </section>

      <section aria-label={t('catalog.filters')} className="grid grid-cols-2 items-center gap-2 sm:flex sm:flex-wrap">
        <select aria-label={t('catalog.all_platforms')} className={selectClass} value={params.get('platform') ?? ''} onChange={(e) => update({ platform: e.target.value })}>
          <option value="">{t('catalog.all_platforms')}</option>
          {(['android', 'ios', 'web'] as const).map((p) => <option key={p} value={p}>{t(`platforms.${p}`)}</option>)}
        </select>
        <select aria-label={t('catalog.all_categories')} className={selectClass} value={params.get('category') ?? ''} onChange={(e) => update({ category: e.target.value })}>
          <option value="">{t('catalog.all_categories')}</option>
          {categories.data?.map((c) => <option key={c.slug} value={c.slug}>{c.name}</option>)}
        </select>
        <select aria-label={t('catalog.all_countries')} className={selectClass} value={params.get('country') ?? ''} onChange={(e) => update({ country: e.target.value })}>
          <option value="">{t('catalog.all_countries')}</option>
          {countries.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
        </select>
        <select aria-label={t('catalog.reward_any')} className={selectClass} value={params.get('reward') ?? ''} onChange={(e) => update({ reward: e.target.value })}>
          <option value="">{t('catalog.reward_any')}</option>
          <option value="with">{t('catalog.reward_with')}</option>
          <option value="without">{t('catalog.reward_without')}</option>
        </select>
        <select aria-label={t('catalog.sort_recent')} className={selectClass} value={params.get('sort') ?? 'recent'} onChange={(e) => update({ sort: e.target.value === 'recent' ? null : e.target.value })}>
          <option value="recent">{t('catalog.sort_recent')}</option>
          <option value="oldest">{t('catalog.sort_oldest')}</option>
        </select>
        <label className="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-700">
          <input type="checkbox" checked={params.get('open') === '1'} onChange={(e) => update({ open: e.target.checked ? '1' : null })} className="h-4 w-4" />
          {t('catalog.open_only')}
        </label>
        {hasFilters && (
          <button type="button" className="text-sm text-brand-700 underline" onClick={() => { setQ(''); setParams(new URLSearchParams()) }}>
            {t('catalog.reset')}
          </button>
        )}
      </section>

      {catalog.isError && <Alert>{t('errors.generic')}</Alert>}
      {catalog.isLoading && <Spinner label={t('common.loading')} />}
      {meta && (
        <>
          <div className="flex flex-wrap items-baseline justify-between gap-2">
            <p className="text-sm text-slate-600" aria-live="polite">{t('catalog.results', { count: meta.total })}</p>
            <p className="text-xs text-slate-500">{t('catalog.declarative_help')}</p>
          </div>
          {items.length === 0 ? (
            <p className="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-600">{t('catalog.empty')}</p>
          ) : (
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {items.map((c) => <CampaignCard key={c.id} campaign={c} />)}
            </div>
          )}
          {meta.last_page > 1 && (
            <nav className="flex items-center justify-center gap-3" aria-label="Pagination">
              <Button variant="secondary" disabled={meta.current_page <= 1} onClick={() => update({ page: String(meta.current_page - 1) })}>
                {t('catalog.previous')}
              </Button>
              <span className="text-sm text-slate-600">{t('catalog.page', { page: meta.current_page, total: meta.last_page })}</span>
              <Button variant="secondary" disabled={meta.current_page >= meta.last_page} onClick={() => update({ page: String(meta.current_page + 1) })}>
                {t('catalog.next')}
              </Button>
            </nav>
          )}
        </>
      )}
    </div>
  )
}
