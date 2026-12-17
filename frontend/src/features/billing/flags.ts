// Paiement désactivé pour le moment (décision du 17/12/2026) : tout est gratuit.
// Pour réactiver : VITE_BILLING_ENABLED=true ici, et BILLING_ENABLED=true côté serveur.
export const billingEnabled = import.meta.env.VITE_BILLING_ENABLED === 'true'
