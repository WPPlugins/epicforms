import type { BotLock, SubmitContext } from '../../../common/types/addon'

type Plugins = { getPlugin: ( name: string ) => { beforeSubmit?: ( form: unknown, setLock: ( l: BotLock ) => void, ctx: SubmitContext ) => void | Promise<void> } | undefined }

// Runs every active action's beforeSubmit in order; a throw aborts the submission.
export async function runBeforeSubmit ( form: any, plugins: Plugins, setLock: ( l: BotLock ) => void, ctx: SubmitContext ): Promise<void> {
  for ( const action of ( form.actions ?? [] ).filter( ( a: any ) => a.active ) ) {
    const beforeSubmit = plugins.getPlugin( action.component )?.beforeSubmit
    if ( beforeSubmit ) await beforeSubmit( form, setLock, ctx )
  }
}
