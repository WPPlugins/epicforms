// Renders an assistant reply as HTML. Replies are model output and may echo
// whatever a form's labels contain, so everything is escaped first and only
// a small Markdown subset is turned back into markup: paragraphs, line
// breaks, bullet and numbered lists, **bold**, *italic* and `code`. No links,
// no raw HTML.

const escape = ( text: string ): string => text
  .replace( /&/g, '&amp;' )
  .replace( /</g, '&lt;' )
  .replace( />/g, '&gt;' )
  .replace( /"/g, '&quot;' )
  .replace( /'/g, '&#39;' )

const inline = ( text: string ): string => escape( text )
  .replace( /`([^`]+)`/g, '<code>$1</code>' )
  .replace( /\*\*([^*]+)\*\*/g, '<strong>$1</strong>' )
  .replace( /(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>' )

const BULLET = /^\s*[-*•]\s+(.*)$/
const NUMBERED = /^\s*\d+[.)]\s+(.*)$/

export function formatReply( text: string ): string {
  return text.trim().split( /\n\s*\n/ ).map( block => {
    const lines = block.split( '\n' )

    if ( lines.every( line => BULLET.test( line ) ) ) {
      return `<ul>${ lines.map( line => `<li>${ inline( line.replace( BULLET, '$1' ) ) }</li>` ).join( '' ) }</ul>`
    }

    if ( lines.every( line => NUMBERED.test( line ) ) ) {
      return `<ol>${ lines.map( line => `<li>${ inline( line.replace( NUMBERED, '$1' ) ) }</li>` ).join( '' ) }</ol>`
    }

    return `<p>${ lines.map( inline ).join( '<br>' ) }</p>`
  } ).join( '' )
}
