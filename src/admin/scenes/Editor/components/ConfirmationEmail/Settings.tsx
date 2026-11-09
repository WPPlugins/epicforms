import React, { useRef } from 'react'
import { useDispatch, useSelector } from 'react-redux'
import ReactSelect from 'react-select'

import LabelSVG from '@epicformbuilder/admin/images/settings/label.svg?react'
import PlaceholderSVG from '@epicformbuilder/admin/images/settings/placeholder.svg?react'

import { updateActionProperty, getTypeTagsSelector, validateEmail } from '@epicformbuilder/admin/data'
import SettingsTab from '@epicformbuilder/admin/editor/components/SettingsTab'
import QuillEditor from '../QuillEditor'

interface ConfirmationEmailSettingsProps {
  id: string
  label: string
  to: string
  replyTo?: string
  subject: string
  body: string
}

type Option = { value: string, label: string }

export default function ConfirmationEmail( { id, label, to, replyTo = '', subject, body }: ConfirmationEmailSettingsProps ) {
  const dispatch = useDispatch()
  // QuillEditor writes its Quill instance to this ref and throws without one.
  const quillRef = useRef<unknown>( null )
  const emailTags: string[] = useSelector( ( state: unknown ) => ( getTypeTagsSelector as any )( state, 'Email' ) )
  const tags: string[] = [ ...useSelector( getTypeTagsSelector as any ) as string[], 'submission' ]

  const update = ( property: string, value: unknown ) => dispatch( updateActionProperty( id, property, value ) )
  const onText = ( property: string ) => ( event: React.ChangeEvent<HTMLInputElement> ) => update( property, event.target.value )

  const options: Option[] = emailTags.map( tag => ( { value: tag, label: `#${ tag }` } ) )
  const selected = options.find( option => option.value === to ) ?? null

  return (
    <div className="tabs">
      <SettingsTab id="confirmation-email-settings-general" label="general" checked={ true }>
        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-label` }>
              <LabelSVG/>
              Label
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-label` }
              type="text"
              className="input-default input-default_dark"
              value={ label }
              onChange={ onText( 'label' ) }
            />
            <div className="component-settings__description">
              Names this email in the form editor. Your visitor doesn’t see it.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-to` }>
              <PlaceholderSVG/>
              To Email
            </label>
          </div>
          <div className="component-settings__row">
            <div className="component-settings__custom_select">
              <ReactSelect<Option>
                inputId={ `${ id }-to` }
                className="react-select"
                classNamePrefix="select"
                placeholder="Choose the Email field"
                noOptionsMessage={ () => 'Add an Email field with a data tag first' }
                isSearchable={ false }
                options={ options }
                value={ selected }
                onChange={ option => option && update( 'to', option.value ) }
              />
            </div>
            <div className="component-settings__description">
              Choose the Email field from your form. The email is sent to the address your visitor enters there.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-reply-to` }>
              <PlaceholderSVG/>
              Reply To
            </label>
          </div>
          <div className="component-settings__row">
            {
              ! validateEmail( replyTo ) &&
              <span className="input-error">
                Please, make sure to provide a correct email
              </span>
            }
            <input
              id={ `${ id }-reply-to` }
              type="text"
              className="input-default input-default_dark"
              value={ replyTo }
              onChange={ onText( 'replyTo' ) }
            />
            <div className="component-settings__description">
              Optional. When your visitor replies to this email, the reply goes to this address.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <label className="component-settings__title" htmlFor={ `${ id }-subject` }>
              <LabelSVG/>
              Subject
            </label>
          </div>
          <div className="component-settings__row">
            <input
              id={ `${ id }-subject` }
              type="text"
              className="input-default input-default_dark"
              value={ subject }
              onChange={ onText( 'subject' ) }
            />
            <div className="component-settings__description">
              This field sets the subject line for the email that will be sent to your visitor.
            </div>
          </div>
        </div>

        <div className="component-settings__section">
          <div className="component-settings__row-flex">
            <div className="component-settings__title">
              <PlaceholderSVG/>
              Body
            </div>
          </div>
          <div className="component-settings__row">
            <QuillEditor
              ref={ quillRef }
              className="custom-quill-dark"
              readOnly={ false }
              defaultValue={ body || '' }
              onChange={ ( event: { target: { value: string } } ) => update( 'body', event.target.value ) }
              tags={ tags }
            />
            <div className="component-settings__description">
              This field sets the content of the email message that will be sent to your visitor.
            </div>
            <div className="component-settings__tags">
              <span className="component-settings__tag">#submission</span>
              <span className="component-settings__description"> - use this special tag to add full submission data inside email</span>
            </div>
            {
              0 < tags.length &&
              <div className="component-settings__tags">
                { tags.map( t => <span key={ t } className="component-settings__tag">#{ t }</span> ) }
                <span className="component-settings__description"> - all the tags your form has</span>
              </div>
            }
          </div>
        </div>
      </SettingsTab>
    </div>
  )
}
