/// <reference types="vite/client" />
/// <reference types="vite-plugin-pwa/react" />

interface ImportMetaEnv {
  readonly VITE_API_URL?: string
  /** « true » pour réactiver les offres payantes et le paiement (désactivés : tout est gratuit). */
  readonly VITE_BILLING_ENABLED?: string
}
