import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router'
import { Button } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { useOpenConversation } from './queries'

/** Ouvre la conversation liée à une candidature (développeur ↔ candidat, Q9). */
export default function MessageButton({ candidateId }: { candidateId: number }) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const open = useOpenConversation()
  const [error, setError] = useState<string | null>(null)

  const go = async () => {
    setError(null)
    try {
      const conversation = await open.mutateAsync(candidateId)
      navigate(`/messages/${conversation.id}`)
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <>
      <Button variant="secondary" onClick={() => void go()} disabled={open.isPending}>{t('messages.write')}</Button>
      {error && <span role="alert" className="text-xs text-red-700">{error}</span>}
    </>
  )
}
