import DOMPurify from 'dompurify'

/**
 * Allowlist sanitiser for rich text that reaches the DOM through
 * dangerouslySetInnerHTML.
 *
 * Two sources feed those sinks and neither is trustworthy: paragraph answers
 * typed by anonymous visitors (the submission endpoint is public by design, so
 * the payload is whatever an attacker POSTs, not whatever Quill produced), and
 * form copy authored by anyone with `edit_posts` — Contributors included —
 * which renders on the public page for every visitor.
 *
 * The list below is deliberately narrower than DOMPurify's own HTML profile:
 * that profile permits `form`, `input` and `button`, which would let a
 * submitted answer paint a credential prompt inside wp-admin. Everything here
 * is markup Quill can actually emit; anything else is dropped.
 */
const ALLOWED_TAGS = [
  'p', 'br', 'span', 'div',
  'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
  'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
  'ol', 'ul', 'li',
  'blockquote', 'pre', 'code',
  'a', 'img', 'hr',
]

const ALLOWED_ATTR = [ 'href', 'target', 'rel', 'class', 'style', 'src', 'alt', 'width', 'height' ]

/** Quill encodes alignment, indentation and syntax highlighting as `ql-*` classes. */
const QUILL_CLASS = /^ql-[\w-]+$/

/**
 * DOMPurify does not sanitise CSS — it hands the `style` attribute back
 * untouched and trusts the browser to ignore nonsense. That is not enough
 * here: `position: fixed; z-index: 9999` overlays wp-admin with attacker
 * markup, and any `url()` turns an admin page view into a request the attacker
 * chose. So `style` survives only for the properties Quill writes.
 */
const ALLOWED_CSS_PROPS = new Set( [
  'color',
  'background-color',
  'text-align',
  'text-decoration',
  'font-family',
  'font-size',
  'font-weight',
  'font-style',
  'direction',
] )

/** No allowed property has a legitimate `url()` or function-call value. */
const UNSAFE_CSS_VALUE = /url\(|expression|javascript:|behaviou?r|@import|\\/i

const CONFIG = {
  ALLOWED_TAGS,
  ALLOWED_ATTR,
  // `data-*` survives sanitising by default; nothing here needs it, and other
  // admin scripts do read data attributes.
  ALLOW_DATA_ATTR: false,
  // Return a string rather than a DocumentFragment.
  RETURN_DOM: false,
  RETURN_DOM_FRAGMENT: false,
}

/**
 * Rebuilds an element's inline style from the allowlist above.
 *
 * Reads through the parsed CSSOM rather than the raw attribute string, so
 * comment-splitting and whitespace tricks in the source cannot smuggle a
 * property past the check.
 *
 * @param node Element whose style attribute is being filtered.
 *
 * @return Declaration list to keep, empty when nothing survives.
 */
function filterStyle ( node: HTMLElement ): string {
  const declarations: string[] = []

  for ( const property of Array.from( node.style ) ) {
    if ( ! ALLOWED_CSS_PROPS.has( property ) ) {
      continue
    }

    const value = node.style.getPropertyValue( property )

    if ( ! value || UNSAFE_CSS_VALUE.test( value ) ) {
      continue
    }

    declarations.push( `${ property }: ${ value }` )
  }

  return declarations.length ? `${ declarations.join( '; ' ) };` : ''
}

let purifier: ReturnType<typeof DOMPurify> | null = null

/**
 * Builds a private DOMPurify instance so the hooks below cannot leak into any
 * other DOMPurify consumer added later. Created lazily: importing this module
 * must not require a DOM.
 */
function getPurifier () {
  if ( purifier ) {
    return purifier
  }

  purifier = DOMPurify( window )

  purifier.addHook( 'afterSanitizeAttributes', node => {
    if ( ! ( node instanceof Element ) ) {
      return
    }

    // A link that survived sanitising still points somewhere hostile-ish, so
    // deny it the opener reference and any ranking benefit.
    if ( node.tagName === 'A' && node.hasAttribute( 'href' ) ) {
      node.setAttribute( 'rel', 'noopener noreferrer nofollow' )
    }

    // Keep Quill's own classes and drop the rest: arbitrary classes let
    // submitted content borrow admin UI styling to overlay or hide chrome.
    if ( node.hasAttribute( 'class' ) ) {
      const kept = Array.from( node.classList ).filter( name => QUILL_CLASS.test( name ) )

      if ( kept.length ) {
        node.setAttribute( 'class', kept.join( ' ' ) )
      } else {
        node.removeAttribute( 'class' )
      }
    }

    if ( node.hasAttribute( 'style' ) ) {
      node.setAttribute( 'style', filterStyle( node as HTMLElement ) )

      if ( ! node.getAttribute( 'style' ) ) {
        node.removeAttribute( 'style' )
      }
    }
  } )

  return purifier
}

/**
 * Returns `html` with everything outside the allowlist removed.
 *
 * Safe to call on already-sanitised markup: the operation is idempotent.
 *
 * @param html Untrusted markup, or any value at all.
 *
 * @return Markup safe to pass to dangerouslySetInnerHTML.
 */
export function sanitizeHtml ( html: unknown ): string {
  if ( typeof html !== 'string' || html === '' ) {
    return ''
  }

  return getPurifier().sanitize( html, CONFIG ) as string
}

export default sanitizeHtml
