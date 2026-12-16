/** N'accepte que des redirections internes (évite les redirections ouvertes vers un site tiers). */
export function safeRedirect(target: string | null): string {
  if (!target || !target.startsWith('/') || target.startsWith('//') || target.startsWith('/\\')) return '/'
  return target
}
