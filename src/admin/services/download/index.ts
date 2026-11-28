import { restHeaders } from '@epicformbuilder/common/services/requestHeaders'

/**
 * Reads the file name from a Content-Disposition header, preferring the
 * RFC 5987 `filename*` form, and falls back when there is none.
 */
export function filenameFrom (disposition: string | null, fallback: string): string {
  if (!disposition) {
    return fallback
  }

  const extended = /filename\*\s*=\s*[^']*''([^;]+)/i.exec(disposition)
  if (extended) {
    try {
      return decodeURIComponent(extended[1].trim())
    } catch {
      // Malformed encoding: try the plain form below.
    }
  }

  const plain = /filename\s*=\s*"([^"]+)"|filename\s*=\s*([^;]+)/i.exec(disposition)

  return (plain?.[1] ?? plain?.[2] ?? '').trim() || fallback
}

/**
 * Downloads a protected file (export, log) by fetching it from the page and
 * saving the result from a Blob URL.
 *
 * A plain <a download> is requested by the browser itself, outside the page.
 * On WordPress Playground that request never reaches the in-browser
 * WordPress, so the browser saved whatever the real host returned as an
 * empty "admin-post.php.html". A fetch() from the page takes the same path
 * as every other admin request. If it fails, fall back to a normal
 * navigation so the server's own error page is shown.
 */
export async function downloadFile (url: string, fallbackName: string): Promise<void> {
  let response: Response

  try {
    response = await fetch(url, { credentials: 'same-origin', headers: restHeaders() })
  } catch {
    window.location.assign(url)
    return
  }

  if (!response.ok) {
    window.location.assign(url)
    return
  }

  const blobUrl = URL.createObjectURL(await response.blob())
  const link = document.createElement('a')
  link.href = blobUrl
  link.download = filenameFrom(response.headers.get('Content-Disposition'), fallbackName)
  link.style.display = 'none'
  document.body.appendChild(link)
  link.click()
  link.remove()

  // Revoking straight away can cancel the download in some browsers.
  setTimeout(() => URL.revokeObjectURL(blobUrl), 60_000)
}
