/**
 * N'accepte qu'un chemin interne, pour qu'un lien piege ne puisse pas renvoyer vers un autre site.
 *
 * @param target valeur du parametre "redirect"
 * @returns le chemin demande, ou l'accueil
 */
export function safeRedirect(target: unknown): string {
  return typeof target === 'string' && /^\/(?![/\\])/.test(target) ? target : '/'
}
