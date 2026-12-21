import React, { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { __, sprintf } from '@wordpress/i18n'

import usePopup from '../../../../../../hooks/Popup'
import { formatMoment } from '../../../../../../services/locale'
import { Button } from '../../../../../../components/Kit'

/* A link without its scheme, as people say it: "example.com/contact-form". */
const bare = link => String( link ).replace( /^https?:\/\//, '' )

/**
 * The form page's header: the way back, the form's name, what we know about
 * where it is, and its actions as labelled buttons.
 *
 * @since 1.7.0 Replaces the grey bar and white box that repeated the title.
 */
export default function Header ( { form, from } ) {
  const navigate = useNavigate()
  const { openPopup } = usePopup()
  const [ copied, setCopied ] = useState( false )
  const timer = useRef( null )

  useEffect( () => () => clearTimeout( timer.current ), [] )

  const published = !! form.publishedUTC
  const date = published
    ? formatMoment( new Date( form.publishedUTC * 1000 ), { day: 'numeric', month: 'short', year: 'numeric' } )
    : ''

  const copyLink = () => {
    if ( ! navigator.clipboard ) {
      return
    }
    navigator.clipboard.writeText( form.pageLink ).then( () => {
      setCopied( true )
      clearTimeout( timer.current )
      timer.current = setTimeout( () => setCopied( false ), 2000 )
    } ).catch( () => {} )
  }

  return (
    <>
      <Link className="ef-back" to={ from }>{ '← ' + __( 'Back', 'epicforms' ) }</Link>
      <div className="ef-form-head">
        <div className="ef-form-head__text">
          <h2>{ form.title || __( 'Untitled form', 'epicforms' ) }</h2>
          <div className="ef-form-head__line">
            { published ? sprintf( __( 'Published %s', 'epicforms' ), date ) : __( 'Not published yet', 'epicforms' ) }
            { form.pageLink && (
              <>
                { ' · ' + __( 'Own page:', 'epicforms' ) + ' ' }
                <a href={ form.pageLink } target="_blank" rel="noopener noreferrer">{ bare( form.pageLink ) }</a>
              </>
            ) }
          </div>
        </div>
        <div className="ef-push">
          <Button variant="primary" onClick={ () => navigate( `/editor/${ form.uid }/fields` ) }>{ __( 'Edit form', 'epicforms' ) }</Button>
          <Button onClick={ () => openPopup( { type: 'embed-form', uid: form.uid, published } ) }>{ __( 'Embed', 'epicforms' ) }</Button>
          { form.pageLink && <Button onClick={ copyLink }>{ copied ? __( 'Copied', 'epicforms' ) : __( 'Copy link', 'epicforms' ) }</Button> }
          <Button onClick={ () => openPopup( {
            type: 'copy-form',
            uid: form.uid,
            title: form.title,
            description: form.description,
            onSuccess: copy => copy?.uid && navigate( `/form/${ copy.uid }/responses?from=${ encodeURIComponent( from ) }` ),
          } ) }>{ __( 'Duplicate', 'epicforms' ) }</Button>
          <Button variant="danger" onClick={ () => openPopup( { type: 'delete-form', uid: form.uid, onSuccess: () => navigate( from ) } ) }>
            { __( 'Delete', 'epicforms' ) }
          </Button>
        </div>
      </div>
    </>
  )
}
