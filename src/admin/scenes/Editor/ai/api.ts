// The AI Assistant's two admin endpoints (manage_options): which AI services
// there are, and one chat turn. The server builds the prompt, calls the
// chosen service and checks the reply; build.ts turns it into a form.

import type { ComponentRules, Reply } from './build'
import { restHeaders } from '@epicformbuilder/common/services/requestHeaders'

export interface ChatMessage {
  role: 'user' | 'assistant'
  content: string
}

export interface Provider {
  id: string
  label: string
  ready: boolean
  note: string
  link: { url: string, label: string } | null
}

export interface Status {
  providers: Provider[]
  provider: string | null
  aiClient: boolean
  components: ComponentRules
}

export interface ChatReply extends Reply {
  provider: string
}

const FAILED = 'The AI Assistant couldn’t answer. Try again in a moment.'

function url( name: string ): string {
  const config = ( window as any ).__EPICFORMBUILDER__
  return config.__ROUTER__.urlFor( config.__WP_API__.root, name, {}, {} )
}

function init( method: 'GET' | 'POST', body?: unknown ): RequestInit {
  return {
    method,
    headers: restHeaders( {
      Accept: 'application/json',
      ...( body ? { 'Content-Type': 'application/json;charset=utf-8' } : {} ),
    } ),
    ...( body ? { body: JSON.stringify( body ) } : {} ),
  }
}

async function json<T>( response: Response, fallback: string ): Promise<T> {
  const body = await response.json().catch( () => null )
  if ( ! response.ok || ! body || 'object' !== typeof body ) {
    throw new Error( 'string' === typeof body?.message && body.message ? body.message : fallback )
  }
  return body as T
}

export async function fetchStatus(): Promise<Status> {
  return json<Status>( await window.fetch( url( 'api.admin.ai.status' ), init( 'GET' ) ), 'The AI Assistant couldn’t be loaded.' )
}

export async function chat( messages: ChatMessage[], form: unknown, provider: string | null ): Promise<ChatReply> {
  return json<ChatReply>( await window.fetch( url( 'api.admin.ai.chat' ), init( 'POST', { messages, form, provider } ) ), FAILED )
}
