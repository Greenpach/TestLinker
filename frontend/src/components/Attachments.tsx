import { useQueryClient } from '@tanstack/react-query'
import { type ChangeEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ApiError, downloadFile, http } from '../lib/api'
import type { Attachment } from '../lib/types'
import { Alert } from './ui'

const sizeLabel = (bytes: number) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} Ko` : `${(bytes / 1024 / 1024).toFixed(1)} Mo`)

/** Pièces jointes privées : le fichier est téléchargé avec la session, jamais par une adresse publique. */
export function AttachmentList({ attachments }: { attachments: Attachment[] }) {
  const { t } = useTranslation()
  const [error, setError] = useState(false)
  if (attachments.length === 0) return null
  return (
    <div className="mt-2 space-y-1">
      <p className="text-xs font-medium text-slate-600">{t('attachments.title')}</p>
      <ul className="flex flex-wrap gap-2">
        {attachments.map((a) => (
          <li key={a.id}>
            <button
              type="button"
              onClick={() => downloadFile(`/attachments/${a.id}`, a.name).catch(() => setError(true))}
              className="rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-brand-700 hover:bg-slate-50"
            >
              {a.name} <span className="text-slate-500">({sizeLabel(a.size)})</span>
            </button>
          </li>
        ))}
      </ul>
      {error && <Alert>{t('errors.generic')}</Alert>}
    </div>
  )
}

/** Ajoute une pièce jointe (image, PDF ou texte ; 5 Mo et 3 fichiers au plus par élément). */
export function AttachmentUpload({ path, count, help }: { path: string; count: number; help?: string }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  if (count >= 3) return null

  const upload = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0]
    e.target.value = ''
    if (!file) return
    setError(null)
    if (file.size > 5 * 1024 * 1024) return setError(t('attachments.too_big'))
    setBusy(true)
    try {
      const form = new FormData()
      form.append('file', file)
      await http.upload(path, form)
      await qc.invalidateQueries()
    } catch (err) {
      setError(err instanceof ApiError ? (Object.values(err.errors)[0]?.[0] ?? t('errors.generic')) : t('errors.generic'))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="mt-2 space-y-1 text-xs">
      <label className={`inline-block cursor-pointer rounded-md border border-dashed border-slate-300 px-2 py-1 text-slate-700 hover:bg-slate-50 ${busy ? 'opacity-50' : ''}`}>
        {busy ? t('attachments.uploading') : t('attachments.add')}
        <input type="file" className="sr-only" accept="image/png,image/jpeg,image/webp,application/pdf,text/plain" disabled={busy} onChange={(e) => void upload(e)} />
      </label>
      <p className="text-slate-500">{help ?? t('attachments.help')}</p>
      {error && <Alert>{error}</Alert>}
    </div>
  )
}
