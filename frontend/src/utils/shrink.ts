const MAX_SIDE = 2048

/**
 * Reduit une photo avant l'envoi : moins de donnees mobiles, et sa position GPS ne quitte pas le telephone.
 *
 * Si le navigateur ne sait pas la lire, le fichier d'origine est renvoye et le serveur decide.
 */
export async function shrink(file: File): Promise<Blob> {
  const bitmap = await createImageBitmap(file).catch(() => null)
  if (!bitmap) {
    return file
  }
  const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height))
  const canvas = document.createElement('canvas')
  canvas.width = Math.max(1, Math.round(bitmap.width * scale))
  canvas.height = Math.max(1, Math.round(bitmap.height * scale))
  const context = canvas.getContext('2d')
  if (!context) {
    return file
  }
  // Le JPEG n'a pas de transparence : fond blanc, comme sur le serveur.
  context.fillStyle = '#fff'
  context.fillRect(0, 0, canvas.width, canvas.height)
  context.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
  bitmap.close()

  return new Promise((resolve) => canvas.toBlob((blob) => resolve(blob ?? file), 'image/jpeg', 0.9))
}
