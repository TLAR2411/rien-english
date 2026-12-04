/**
 * SEO files made at build time (T41), from .env:
 *   VITE_ALLOW_INDEXING=true → Google may list the public pages (production only!)
 *   otherwise                → "noindex" everywhere (local, test servers)
 * - index.html: the <!-- seo:robots --> mark becomes the robots meta tag.
 * - robots.txt: admin / student pages are never listed; the sitemap comes from the API
 *   (VITE_API_URL/sitemap.xml — Google accepts a sitemap on another domain named here).
 */
export default function seoFiles(env) {
  const allowIndexing = env.VITE_ALLOW_INDEXING === 'true'
  const apiUrl = (env.VITE_API_URL || '').replace(/\/+$/, '')

  const robotsTxt = allowIndexing
    ? [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /student',
        'Disallow: /reset-password',
        '',
        `Sitemap: ${apiUrl}/sitemap.xml`,
        '',
      ].join('\n')
    : 'User-agent: *\nDisallow: /\n'

  return {
    name: 'rien-seo-files',
    transformIndexHtml(html) {
      const tag = `<meta name="robots" content="${allowIndexing ? 'index, follow' : 'noindex, nofollow'}" />`

      return html.replace('<!-- seo:robots -->', tag)
    },
    generateBundle() {
      this.emitFile({ type: 'asset', fileName: 'robots.txt', source: robotsTxt })
    },
  }
}
