import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { isLayoutComponent } from '@epicformbuilder/admin/data/layoutComponents'

export interface ExampleField {
  id: string
  component: string
  label: string
  value: string
}

interface FormField { id: string, component: string, label: string }
interface FormStep { fields?: FormField[] }

/* A form as the dashboard holds it: either its own JSON (`steps`), or what
   `fetchForm()` returns (`api.admin.forms.get`), where the published JSON sits
   under `form.json` and a form that was never published has none. */
export interface ExampleForm {
  steps?: FormStep[]
  form?: { json?: { steps?: FormStep[] } }
}

const PARAGRAPH = 'Hi, I\'d like to know more about your services.'
const MAX_FIELDS = 4

const HOME_FIELDS: ExampleField[] = [
  { id: 'name', component: 'Name', label: 'Name', value: 'Jane Doe' },
  { id: 'email', component: 'Email', label: 'Email', value: 'jane@example.com' },
  { id: 'message', component: 'Paragraph', label: 'Message', value: PARAGRAPH },
]

/* Today's date in the visitor's own time zone, as YYYY-MM-DD. */
const localDate = (): string => {
  const now = new Date()
  const pad = ( n: number ): string => String( n ).padStart( 2, '0' )
  return `${ now.getFullYear() }-${ pad( now.getMonth() + 1 ) }-${ pad( now.getDate() ) }`
}

const valueFor = ( component: string ): string => {
  switch ( component ) {
    case 'FirstName': return 'Jane'
    case 'LastName': return 'Doe'
    case 'Name': return 'Jane Doe'
    case 'Email': return 'jane@example.com'
    case 'Paragraph': return PARAGRAPH
    case 'Date': return localDate()
    default: return 'Example answer'
  }
}

/**
 * Made-up answers for the Example row shown where a form has no responses yet.
 * With no form: a name, an email and a message. With a form: its first four
 * answerable fields; layout fields and add-on fields are left out.
 */
export function exampleFields ( form?: ExampleForm | null ): ExampleField[] {
  if ( ! form ) {
    return HOME_FIELDS.map( f => ( { ...f } ) )
  }

  const steps = form.steps ?? form.form?.json?.steps ?? []
  const result: ExampleField[] = []

  for ( const step of steps ) {
    for ( const f of step?.fields ?? [] ) {
      if ( MAX_FIELDS <= result.length ) {
        return result
      }
      if ( ! f || isLayoutComponent( f.component ) || PluginsLoader.getEditorPart( f.component ) ) {
        continue
      }
      result.push( { id: f.id, component: f.component, label: f.label, value: valueFor( f.component ) } )
    }
  }

  return result
}
