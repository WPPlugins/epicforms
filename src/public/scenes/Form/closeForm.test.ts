import { describe, it, expect } from 'vitest'
import { toClosed } from '../../data/closed'
import { buildFormContext } from './formContext'

describe('toClosed', () => {
  it('accepts a Closed value', () => {
    const closed = { code: 'closed', message: 'This form is closed.' }

    expect(toClosed(closed)).toEqual(closed)
  })

  it('keeps the owner note of a Closed value', () => {
    const closed = { code: 'closed', message: 'Closed.', note: 'Turn the switch on.' }

    expect(toClosed(closed)).toEqual(closed)
  })

  it('unwraps a refusal body', () => {
    const inner = { code: 'person_limit', message: "You've already sent this form." }

    expect(toClosed({ code: 'epicforms_form_unavailable', data: { closed: inner } })).toEqual(inner)
  })

  it('rejects a malformed refusal body even when it has a message', () => {
    expect(toClosed({ code: 'epicforms_form_unavailable', message: 'Nope', data: {} })).toBeNull()
    expect(toClosed({ code: 'epicforms_form_unavailable', message: 'Nope', data: { closed: { code: 1 } } })).toBeNull()
    expect(toClosed({ code: 'epicforms_form_unavailable', message: 'Nope' })).toBeNull()
  })

  it('rejects anything else', () => {
    expect(toClosed({ code: 'other', data: {} })).toBeNull()
    expect(toClosed({ code: 'epicforms_form_unavailable', data: {} })).toBeNull()
    expect(toClosed(null)).toBeNull()
    expect(toClosed(undefined)).toBeNull()
    expect(toClosed('closed')).toBeNull()
    expect(toClosed({ code: 'x' })).toBeNull()
  })
})

describe('buildFormContext closeForm', () => {
  it('hands closeForm to the fields', () => {
    const closeForm = () => true
    const context = buildFormContext({}, () => undefined, 'form-1', 't', undefined, undefined, closeForm)

    expect(context.closeForm).toBe(closeForm)
  })
})
