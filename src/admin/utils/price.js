import React from "react";

export const makeOnBeforeInput =
  (decimals: number) => (e: React.FormEvent<HTMLInputElement>) => {
    const ne = e.nativeEvent as InputEvent
    const data = ne?.data ?? ''
    const inputType = ne?.inputType ?? ''

    if (inputType === 'insertFromPaste' || inputType.startsWith('delete')) return
    if (!data) return

    const el = e.currentTarget
    const { selectionStart, selectionEnd, value } = el
    const next =
      value.slice(0, selectionStart ?? value.length) + data +
      value.slice(selectionEnd ?? value.length)

    const allowed = /^\d+(?:[.,]\d*)?$/.test(next)
    if (!allowed) { e.preventDefault(); return }

    const [, frac = ''] = next.replace(',', '.').split('.')
    if (frac.length > decimals) e.preventDefault()
  }

export const sanitizePriceValue = (raw: string, decimals: number) => {
  let v = raw.replace(/[^\d.,]/g, '')

  const firstSep = v.search(/[.,]/)
  if (firstSep !== -1) {
    const head = v.slice(0, firstSep + 1)
    const tail = v.slice(firstSep + 1).replace(/[.,]/g, '')
    v = head + tail
  }

  if (v.startsWith('.') || v.startsWith(',')) return ''

  if (firstSep !== -1 && firstSep === v.length - 1) return v

  const [intPart, fracPart = ''] = v.split(/[.,]/)
  const sep = firstSep !== -1 ? v[firstSep] : '.'
  const frac = fracPart.slice(0, decimals)

  return frac ? `${intPart}${sep}${frac}` : intPart
}