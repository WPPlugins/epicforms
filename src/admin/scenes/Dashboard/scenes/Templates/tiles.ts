import type { FormTemplateTile } from '../../../../../common/types/addon'

export const CORE_TEMPLATES: FormTemplateTile[] = [
  {
    id: 'contact',
    title: 'Contact Form',
    description: 'A simple contact form with name, email, and message fields.',
    tags: ['Contact'],
    icon: '📧',
  },
  {
    id: 'contact-extended',
    title: 'Extended Contact Form',
    description: 'A simple contact form with name, email, and message fields.',
    tags: ['Contact'],
    icon: '📧',
  },
  {
    id: 'feedback',
    title: 'Feedback Form',
    description: 'Collect feedback from your users with this template.',
    tags: ['Survey'],
    icon: '📝',
  },
  {
    id: 'support',
    title: 'Support Request',
    description: 'Let users submit support requests easily.',
    tags: ['Support'],
    icon: '🛠️',
  },
  {
    id: 'customer-satisfaction-survey',
    title: 'Customer Satisfaction Survey',
    description: 'Collect customer feedback to improve your products and services.',
    tags: ['Survey'],
    icon: '📊',
  },
  {
    "id": "event-rsvp",
    "title": "Event RSVP Form",
    "description": "Let guests RSVP for events with contact info and attendance preferences.",
    "tags": ["Event"],
    "icon": "🎟️"
  }
]

/** Core tiles first, then add-on tiles in registration order; core ids win and duplicates show once. */
export function templateTiles( core: FormTemplateTile[], addon: FormTemplateTile[] ): FormTemplateTile[] {
  const out = [ ...core ]
  const seen = new Set( out.map( t => t.id ) )
  for ( const tile of addon ) {
    if ( !tile || typeof tile.id !== 'string' || !tile.id || typeof tile.title !== 'string' || !tile.title ) continue
    if ( seen.has( tile.id ) ) continue
    seen.add( tile.id )
    out.push( {
      id: tile.id,
      title: tile.title,
      description: typeof tile.description === 'string' ? tile.description : '',
      icon: typeof tile.icon === 'string' ? tile.icon : '',
      tags: Array.isArray( tile.tags ) ? tile.tags.filter( ( g: unknown ) => typeof g === 'string' ) : [],
    } )
  }
  return out
}
