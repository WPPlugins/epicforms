import React, { useCallback, useEffect, useRef, useState, useMemo } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import { FormProvider, useForm } from 'react-hook-form'
import { Country as Countries } from 'country-state-city'

import LogoSVG from '../../images/logo-red-28.svg?react'
import { FAILED, IN_PROGRESS, MIN_PROCESSING_MESSAGE_MS, SUCCEEDED, resetSend, dismissResult, send, getSendErrorStatusSelector, getSendErrorMessageSelector, getSendErrorCodeSelector, getSendErrorDataSelector } from '@epicformbuilder/public/data'
import { closedFromError, resolveRefresh, toClosed } from '../../data/closed'
import Closed from '../Closed'
import { closedBeforeResubmit } from './closedBeforeResubmit'

/* How long the success / failure message stays on screen before it clears
   itself. The message is non-blocking — starting another submission clears it
   immediately — so this only bounds how long it lingers when the visitor does
   nothing. Change this one value to tune it. */
const SUCCESS_MESSAGE_TTL_MS = 8000
import { fetchForm, verifyCaptcha } from '../../services/api'
import {
  getComponent,
  NotFound,
} from '@epicformbuilder/public/form/components'
import usePlugins from '@epicformbuilder/common/hooks/Plugins'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { buildFormContext } from './formContext'
import { runBeforeSubmit } from './runBeforeSubmit'
import { runAfterSuccess } from './runAfterSuccess'
import { notifySent } from './notifySent'
import { conversionTracker } from './tracking'
import { stepCount, isLastStep, pinnedParts, firstErrorLocation } from './steps'
import { stripHidden, useHidden } from './hidden'
import { mergeStartingState } from './startingState'
import { useFormObserver } from './observe'
import { resetAfterSend } from './resetAfterSend'
import { Honeypot, honeypotEnabled, honeypotHeaders } from './honeypot'
import { coreSpamCheck, createSpamCheck, guardedSubmit, runCaptcha } from './captcha'
import SpamCheckHost, { SpamCheckNotice } from './captcha/Widget'
import CheckingMessage from './captcha/CheckingMessage'
import { AboveForm, BelowForm, BesideSubmit as BesideSubmitSlot } from './AddonSlots'

const NONE = new Set()

export const getFormDefaults = form => form.steps.reduce((acc, s) => s.fields.reduce((acc, f) => {
  switch (f.component) {
    case 'Date':
    case 'Time':
      acc[f.id] = null
      break;
    case 'Radio':
      acc[f.id] = f.defaults[0] || undefined
      break;
    case 'Checkbox':
      acc[f.id] = f.defaults
      break;
    case 'Country':
      const countries = 0 < f.options.length ? f.options : Countries.getAllCountries()
      acc[f.id] = 0 < f.defaults.length
          ? f.defaults[0].isoCode
          : ( 0 < f.placeholder.length ? '' : countries[0].isoCode )
      break;
    case 'State':
      /*acc[f.id] = f.showSelect
          && ( ! f.fixed && f.defaults[f.source] && f.defaults[f.source][0] )
          || ( f.fixed && f.defaults[f.isoCode] && f.defaults[f.isoCode][0] )
          || ( 0 < f.placeholder.length && '' )
          || ''*/
      acc[f.id] = ''
      break;
    case 'File':
      acc[f.id] = []
      break;
    case 'Select':
      acc[f.id] = 0 < f.defaults.length
          ? f.defaults[0]
          : ( 0 < f.placeholder.length ? '' : f.options[0] )
      break;
    default: {
      const part = PluginsLoader.getPlugin( f.component )
      acc[f.id] = part && 'initialValue' in part ? part.initialValue : ''
    }
  }
  return acc
}, acc), {})

function MadeBy() {
  const show = window?.__EPICFORMBUILDER__?.__MADE_BY__
  if (!show) return null

  return (
    <div className="epicforms-made-by">
      <a
        href="https://epicformbuilder.com"
        target="_blank"
        rel="noopener noreferrer"
      >
        <LogoSVG width="14" height="14" />
        Made with Epic Forms
      </a>
    </div>
  )
}

/**
 * @param startingStates What add-ons asked the form to open with (PublicPart.startingState), already awaited.
 * @param preview        True in the block editor and the Elementor editor; add-ons hear it (onFormChange, slots).
 */
export default function Form ({ form, submissionToken: initialSubmissionToken, startingStates = [], preview = false }) {

  /* The answers and step the form opens with: its defaults with the add-ons'
     starting answers laid over them. Read once, when the form mounts. */
  const [start] = useState(() => mergeStartingState(getFormDefaults(form), form, startingStates))

  /* The bot-lock screen an add-on's beforeSubmit may show (PublicPart
     contract). Core's own Spam check never shows it: suspected spam is filed in
     the spam folder, and the visitor sees the normal success message. */
  const [lock, setLock] = useState({ show: false, score: 0.0, threshold: 0.0 })
  const dispatch = useDispatch()
  const sendStatus = useSelector(store => store.sending)
  const sendErrorStatus = useSelector(getSendErrorStatusSelector)
  const sendErrorMessage = useSelector(getSendErrorMessageSelector)
  const sendErrorCode = useSelector(getSendErrorCodeSelector)
  const sendErrorData = useSelector(getSendErrorDataSelector)
  /* Set when the server refuses a submission because the form closed (or hit
     a limit) since the page loaded: the form is then replaced by the message. */
  const [closed, setClosed] = useState(null)
  /* The closed reason a background refetch found right after a successful
     submit (that submission may have taken the last spot). The thank-you stays
     as it is; the message replaces the form once it would show again. */
  const closedAfterSuccess = useRef(null)
  /* Lets a field (a payment the server refused as closed or full) replace the
     form with the same message, through useFormContext().closeForm. */
  const closeForm = useCallback((value) => {
    const next = toClosed(value)
    if (!next) return false
    setClosed(next)
    return true
  }, [])
  /* What an add-on put in place of the form through useFormContext().showPanel.
     The form stays mounted underneath (hidden), so answers and field state
     survive, unlike `closed`. */
  const [panel, setPanel] = useState(null)
  const showPanel = useCallback(node => setPanel(node ?? null), [])
  const [step, setStep] = useState(start.step)
  const plugins = usePlugins()
  const count = stepCount( form )
  const { headers, footers } = useMemo( () => pinnedParts( form, name => plugins.getPlugin( name ) ), [] )
  /* The signed submission token for the submission this form is about to
     create. Held here (not in Redux) because it is spent on use: once a
     submission succeeds, the next one needs a fresh token for the same form. */
  const [submissionToken, setSubmissionToken] = useState(initialSubmissionToken)
  const tokenRef = useRef(submissionToken)
  tokenRef.current = submissionToken

  /* Refetches the form for a fresh submission token. A closed form sends none,
     so the old token stays rather than being blanked (see resolveRefresh).
     Resolves to what to show: `closed` is the reason when the form closed. */
  const refreshSubmission = after => fetchForm(form.id).then(result => {
    const next = resolveRefresh(result, tokenRef.current, after)
    setSubmissionToken(next.token)
    if (next.showClosed) setClosed(next.closed)
    return next
  })

  /* Holds the pending "hide the message" timer so a new submission (or unmount)
     can cancel it before it clears a message that is no longer the one it was
     scheduled for. */
  const dismissTimer = useRef(null)

  /* The spam honeypot (see ./honeypot): read once, on submit. */
  const honeypot = useRef(null)
  const withHoneypot = useMemo( () => honeypotEnabled(), [] )

  /* The Spam check core runs on this form, if any (see ./captcha). */
  const spamCheck = useMemo( () => {
    const action = coreSpamCheck( form )
    return action ? createSpamCheck( action ) : null
  }, [] )
  /* One submit at a time: a double click or a second Enter while the check
     or the send runs is ignored. */
  const captchaRunning = useRef( false )
  /* True while the Spam check runs: its checking message shows. */
  const [checking, setChecking] = useState( false )
  useEffect(() => () => { if ( dismissTimer.current ) clearTimeout( dismissTimer.current ) }, [])

  /* Only worth padding the request when there is a processing message to read. */
  const processingFloorMs = useMemo(
    () => form.actions.some(a => 'ProcessingMessage' === a.component && a.active)
      ? MIN_PROCESSING_MESSAGE_MS
      : 0,
    []
  )

  const reactHookForm = useForm({
    mode: 'all',
    reValidateMode: 'onChange',
    shouldFocusError: true,
    defaultValues: start.values
  })

  /* Add-ons (e.g. conditional rules) can hide fields and actions for the
     current answers (PublicPart.hidden). A hidden field isn't rendered, is
     unregistered (so its rules don't run) and isn't sent. Forms with no such
     add-on don't watch their values at all. */
  const hidingParts = useMemo( () => PluginsLoader.publicParts().filter( ( [ , part ] ) => 'function' === typeof part?.hidden ), [] )
  const hidden = useHidden( form, reactHookForm, hidingParts )

  /* Add-ons can follow the answers and the step (PublicPart.onFormChange).
     Forms with no such add-on don't watch their values for it. */
  const observingParts = useMemo( () => PluginsLoader.publicParts().filter( ( [ , part ] ) => 'function' === typeof part?.onFormChange ), [] )
  const { silently, hold: holdChanges, release: releaseChanges } = useFormObserver( form, reactHookForm, observingParts, step, submissionToken, preview )
  /* What was hidden when the visitor submitted: decides which client-run
     actions (messages, redirects) apply to this submission. */
  const [submittedHidden, setSubmittedHidden] = useState(NONE)

  /* Conversion tracking: what was sent with which token (answers stay here,
     only an add-on's payment amount is read from them), and a tracker that
     announces each token's success once. */
  const formElement = useRef(null)
  const sent = useRef({ token: null, values: {} })
  const [track] = useState(() => conversionTracker())

  const submitHandler = (data) => guardedSubmit( captchaRunning, () => submitOnce( data ) )

  const submitOnce = async (data) => {
    // Prevent duplicate submission if request is already in progress or succeeded
    if ([SUCCEEDED, IN_PROGRESS].includes(sendStatus)) return;

    // The form was found closed or full right after the last success and the
    // thank-you is still showing: say so now rather than send and be refused.
    const closedNow = closedBeforeResubmit( closedAfterSuccess.current )
    if ( closedNow ) { setClosed( closedNow ); return }

    // A new submission is starting; cancel any pending message-dismiss timer so
    // it cannot later clear this new submission's own message.
    if ( dismissTimer.current ) { clearTimeout( dismissTimer.current ); dismissTimer.current = null }

    setSubmittedHidden( hidden )
    const prepared = stripHidden( { ...data }, hidden );
    for (const key in prepared) {
      if (!Object.prototype.hasOwnProperty.call(prepared, key)) continue;
      if (typeof prepared[key]?.get === 'function') {
        prepared[key] = await prepared[key].get();
      } else {
        prepared[key] = await prepared[key];
      }
    }

    /* Core's Spam check first, hidden, before any add-on step. It runs
       whatever an add-on hides: the server checks every submission. */
    if ( spamCheck ) {
      setChecking( true )
      try {
        await runCaptcha( spamCheck, submissionToken, ( result, token, siteKey ) => verifyCaptcha( form.id, result, token, siteKey ) )
      } finally {
        setChecking( false )
      }
    }

    await runBeforeSubmit( form, plugins, setLock, { submissionToken }, hidden )

    sent.current = { token: submissionToken, values: prepared }

    // Main API submission
    try {
      await dispatch(send(form.id, submissionToken, prepared, processingFloorMs, honeypotHeaders(honeypot.current)));
      /* Sent: from here until just after the reset, the form's changes are
         core's own (the File field empties itself as soon as react-hook-form
         marks the submit successful), not the visitor's. */
      holdChanges()
      return true;
    } catch (err) {
      // Re-throw to let RHF know submission failed
      throw err;
    }
  };

  /**
   * If the form was submitted successfully
   * - re-fetch new Submission ID so the new submission won't overwrite the previous one
   * - reset the form fields
   */
  useEffect(() => {
    switch (sendStatus) {
      case FAILED: {
        const refusal = closedFromError({ code: sendErrorCode, data: sendErrorData })
        if (refusal) {
          setClosed(refusal)
          break
        }

        /* A guest's email is missing or invalid on a form limited per person:
           show the server's text as that field's own error, like a rule the
           browser checked, instead of a general failure message. */
        const emailField = 'epicforms_person_email_required' === sendErrorCode ? sendErrorData?.field : null
        const at = emailField ? firstErrorLocation(form, { [emailField]: true }) : null
        if (at) {
          reactHookForm.setError(at.id, { type: 'server', message: sendErrorMessage }, { shouldFocus: false })
          dispatch(dismissResult())
          if (at.step !== step) {
            setStep(at.step)
          }
          setTimeout(() => reactHookForm.setFocus(at.id), 0)
          break
        }

        /* The server's rejection message is already surfaced to the visitor
           by FailureMessage (see getSendErrorMessageSelector). A 401 means
           the signed submission token expired or no longer matches this
           form/session — the same failure would repeat on every retry, so
           fetch a fresh token in the background rather than making the
           visitor reload the page. */
        if (401 === sendErrorStatus) {
          /* Refreshing here mints a NEW submission UID (§5.4) — any file
             already uploaded was recorded under the OLD one, so silently
             refreshing would orphan every one of those rows and leave the
             visitor with a permanent 422 on their next submit attempt with
             no way to recover. Spec §11.4: "a refresh after side effects
             have been recorded must be refused client-side." Only refresh
             when nothing attested has been recorded yet; otherwise leave the
             token alone and let FailureMessage surface the server's expiry
             message so the visitor reloads manually and re-uploads. */
          const uploadFieldIds = form.steps
            .flatMap(s => s.fields)
            .filter(f => 'File' === f.component || PluginsLoader.getPlugin(f.component)?.recordsPendingValues)
            .map(f => f.id)

          const hasUploadedValue = uploadFieldIds
            .map(id => reactHookForm.getValues(id))
            .some(value => Array.isArray(value) && value.length > 0)

          if (!hasUploadedValue) {
            refreshSubmission('unauthorized')
              .catch(() => {
                // Best-effort refresh: if it fails too, the next manual retry
                // will surface the same expiry error again.
              })
          }
        }
        break;
      }

      case SUCCEEDED:
        /* Usually reached before the submit handler goes on, so hold the
           add-ons' reports here too (see holdChanges above). */
        holdChanges()
        try {
          /* Once per send, whatever the form's actions are: first, so every
             add-on hears it before an action leaves the page. */
          notifySent( PluginsLoader.publicParts(), form, { submissionToken: sent.current.token, preview } )

          /* Before any Redirect, which waits for it (bounded). The browser
             can't know the server's spam verdict, so this fires for every
             submission the server accepted. */
          const tracked = track(sent.current.token, form, formElement.current, sent.current.values, plugins)
          const handled = runAfterSuccess(form, plugins, submittedHidden, { tracked })

          if (handled) {
            releaseChanges()
          } else {
            /* A spent token can't be reused, so the next submission needs its
               own: re-fetch the form to get a fresh one. */
            refreshSubmission('success')
              .then(next => {
                closedAfterSuccess.current = next.closed
                dispatch(resetSend())
              })
              .then(() => {
                /* Does reset all the standard input fields, however some complex fields
                (React-Select, Quill, a canvas-based drawing input, etc.) need more than
                that, so each complex field holds its own reset logic inside itself */
                resetAfterSend(formElement.current, reactHookForm, getFormDefaults(form), silently)
                setStep(0)
              })
              .finally(releaseChanges)
              .then(() => {
                /* Give the visitor time to read the thank-you, then clear it so
                   the form returns to a clean state without a page reload. */
                dismissTimer.current = setTimeout(() => {
                  dispatch(dismissResult())
                  if (closedAfterSuccess.current) setClosed(closedAfterSuccess.current)
                }, SUCCESS_MESSAGE_TTL_MS)
              })
          }

        } catch (error) {
          releaseChanges()
          console.log(`Post-submission hook error: ${ error.message }`, error)
        }
        break;
      default:
        /* do nothing since we have undefined and in progress statuses as well which we do not want to process atm */
    }
  }, [sendStatus])

  /* Every step is rendered once and stays mounted; only the current one is
     shown. Fields that hold client state (uploads, signatures, payments)
     keep it when the visitor goes Back and forth. */
  const stepInputs = useMemo( () => form.steps.map( ( { fields, layout } ) => {
    const inputProperties = fields.reduce( ( acc, f ) => ( { ...acc, [f.id]: f } ), {} )

    return layout
        .slice()
        /* sorting component by Y axis so they are layered properly on the layout */
        .sort((x, y) => {
          if (x.y !== y.y) {
            return x.y - y.y;
          }
          /* if Y axis is the same, sort by X axis */
          return x.x - y.x;
        } )
        .map( component => {
          let FormComponent
          try {
            FormComponent = getComponent( inputProperties[component.i].component, plugins )
          } catch ( error ) {
            FormComponent = NotFound.bind( null, { text: error?.message || 'Component not found' } )
          }
          // - 30 pixels to accommodate padding the editor has which we do not need when rendering the actual form.
          const height = component.minH !== component.h && { minHeight: ( component.h * 5 - 30 ) + 'px' }
          return (
              <div
                  key={ component.i }
                  className={ `epicforms-cell col-span-${ component.w } col-start-${ ( component.x + 1 ) } ${ inputProperties[component.i].component } flex flex-col` }
                  style={ height || {} }
              >
                <FormComponent { ...inputProperties[component.i] }/>
              </div>
          )
        } )
  } ), [] )

  /* A final submit can fail on a field of a hidden step: show that step and
     focus the field once it is visible. */
  const onInvalid = errors => {
    const at = firstErrorLocation( form, errors )
    if ( ! at || at.step === step ) return
    setStep( at.step )
    setTimeout( () => reactHookForm.setFocus( at.id ), 0 )
  }

  const notices = useMemo(() => form.actions
    .filter(item =>
      item.active &&
      ! submittedHidden.has(item.id) &&
      ['SuccessMessage', 'FailureMessage', 'ProcessingMessage'].includes(item.component)
  ).map(item => {
    const FormComponent = getComponent( item.component, plugins )
    return <FormComponent key={ item.id } { ...item }/>
  }), [submittedHidden])

  /* PublicPart.BesideSubmit for fields that draw their own Submit-like row. */
  const BesideSubmit = useMemo( () => () => <BesideSubmitSlot form={ form } preview={ preview }/>, [] )

  const formContext = buildFormContext( reactHookForm, submitHandler, form.id, submissionToken, { step, setStep, stepCount: count }, hidden, closeForm, BesideSubmit, showPanel )

  if (closed) {
    return <Closed closed={closed} />
  }

  return (
    <>
      {
        lock.show &&
        <div className="bot-lock">
          <span>We have detected you as a bot with your score of { lock.score } points and the threshold set to
            { lock.threshold } points.<br/>Please, contact website administrator regarding the issue.</span>
        </div>
      }

      <FormProvider { ...formContext }>
        <AboveForm form={ form } preview={ preview }/>

        { panel }

        <form
          ref={ formElement }
          action="#"
          method="POST"
          style={ panel ? { display: 'none' } : undefined }
          onSubmit={ e => isLastStep( step, count )
            ? reactHookForm.handleSubmit( submitHandler, onInvalid )( e )
            : e.preventDefault() }
        >

          { headers.map( ({ key, item, Component }) =>
            <div key={ `h-${ key }` } className="col-span-12"><Component item={ item } form={ form }/></div> ) }

          { stepInputs.map( ( nodes, i ) =>
            <div key={ `step-${ i }` } data-epicforms-step={ i } style={ { display: i === step ? 'contents' : 'none' } }>
              { nodes.filter( node => ! hidden.has( node.key ) ) }
            </div> ) }

          { spamCheck && <SpamCheckHost spamCheck={ spamCheck }/> }

          { withHoneypot && <Honeypot ref={ honeypot }/> }

          { footers.map( ({ key, item, Component }) =>
            <div key={ `f-${ key }` } className="col-span-12"><Component item={ item } form={ form }/></div> ) }

          <div className={`col-span-12 flex flex-col`}>
            { checking && <CheckingMessage message={ spamCheck?.action.message }/> }
            { notices }
          </div>
        </form>

        { spamCheck && <SpamCheckNotice spamCheck={ spamCheck }/> }

        <BelowForm form={ form } preview={ preview }/>
      </FormProvider>

      <MadeBy />
    </>
  )
}
