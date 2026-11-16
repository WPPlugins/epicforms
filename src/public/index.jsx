import { createRoot } from 'react-dom/client'

import './public.css'
import App from './App'

import ConfigurationLoader from '@epicformbuilder/common/services/ConfigurationLoader'
import { fetchPublishedForms } from '@epicformbuilder/public/services/api'
import PickAForm from './scenes/PickAForm'

function init() {
  const widgets = document.querySelectorAll( '.epicforms:not([data-initialized="true"])' )
  if ( 0 !== widgets.length ) {
    if ( ! window.__EPICFORMBUILDER__ ) {
      window.__EPICFORMBUILDER__ = {
        __WP_API__: window?.wpApiSettings
      }
    }

    widgets.forEach(
      async element => {
        const root = createRoot( element )
        try {
          // Set a flag to avoid double initialization.
          element.setAttribute( 'data-initialized', 'true' )
          const id = element.dataset?.id || null
          if ( ! id && window?.elementor ) {
            throw new Error( `No Form is assigned to this widget.` )
          }

          root.render(
            <App id={ id } preview={ !! window?.elementorFrontend?.isEditMode?.() }/>
          )
        } catch ( error ) {
          await ConfigurationLoader.load( "public" )
          let options = [], loadError = null
          try {
            options = await fetchPublishedForms()
          } catch ( e ) {
            loadError = e?.message || 'The list of forms could not be loaded.'
          }

          root.render(
            <PickAForm
              options={ options.map( form => ({ value: form.uid, label: form.title }) ) }
              error={ loadError }
              onChange={ ( form_id ) => {
                let widgetModel = elementor.getPanelView().getCurrentPageView().model
                widgetModel.setSetting( 'form_id', form_id )
                // Call Elementor's jQuery to update the select field in the panel.
                const select = window.parent.jQuery( '#elementor-controls select[data-setting="form_id"]' );
                select.val( form_id ).trigger( 'change' );
              }}
            />
          )
        }
      }
    )
  }
}

// Elementor editor's iframe.
if ( window?.jQuery && window?.elementorFrontend && elementorFrontend.isEditMode() ) {
  jQuery( window ).on(
    'elementor/frontend/init',
    () => {
      elementorFrontend.hooks.addAction( 'frontend/element_ready/epicforms.default', init )
    }
  )
// Elementor preview/view mode.
} else {
  document.addEventListener('DOMContentLoaded', init )
}
