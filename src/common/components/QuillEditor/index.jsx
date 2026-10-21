import React, { forwardRef, useEffect, useRef } from 'react'
import Quill from 'quill'
import { Mention, MentionBlot } from 'quill-mention'

import 'quill/dist/quill.snow.css'

// Editor is an uncontrolled React component
const QuillEditor = forwardRef(
    ( { className, readOnly, defaultValue, onChange, tags }, ref ) => {
      const containerRef = useRef( null )

      useEffect( () => {
        ref.current?.enable( !readOnly )
      }, [ ref, readOnly ] )

      useEffect(() => {
        const container = containerRef.current
        const editorContainer = container.appendChild(
          container.ownerDocument.createElement( 'div' ),
        )

        // We register 'mentions' only if tag are provided.
        tags && Quill.register( { 'blots/mention': MentionBlot, 'modules/mention': Mention } )

        let formats = [ 'header', 'bold', 'italic', 'underline', 'strike', 'blockquote', 'list' ];
        tags && formats.push('mention')

        const quill = new Quill( editorContainer, {
          theme: 'snow',
          modules: {
            toolbar: [
              [{ 'header': [1, 2, false] }],
              ['bold', 'italic', 'underline', 'strike', 'blockquote'],
              [
                { 'list': 'ordered' },
                { 'list': 'bullet' },
                { 'indent': '-1' },
                { 'indent': '+1' }],
              ['clean'],
            ],
            ...(
                tags &&
                {
                  mention: {
                    mentionDenotationChars: ['#'],
                    source: (searchTerm, renderList) => {
                      const list = tags.map(tag => ({id: tag, value: tag}))
                      searchTerm.length === 0
                          ? renderList(list, searchTerm)
                          : renderList(
                              list.filter(element => element.value.toLowerCase().indexOf(searchTerm.toLowerCase())),
                              searchTerm
                          )
                    }
                  }
                }
            )
          },
          formats,
        })

        // Set the editor's content.
        quill.root.innerHTML = defaultValue

        ref.current = quill

        quill.on( Quill.events.TEXT_CHANGE, ( ...args ) => {
          onChange && onChange( quill.root.innerHTML )
        })

        return () => {
          quill.off( Quill.events.TEXT_CHANGE )
          container.innerHTML = ''
          ref.current.root.innerHTML = ''
          ref.current = null
        };
      }, [ ref ] )

      /**
       * Update the editor's content when the value changes
       * (needed for controlled react-hook-form components).
       */
      /*useEffect(() => {
        if ( ! ref.current ) {
          return
        }
        // Set the editor's content.
        ref.current.root.innerHTML = defaultValue
        // Set the cursor to the end of the content after content was rendered.
        requestAnimationFrame( () => {
          ref.current.setSelection( ref.current.getLength(), 0 )
        } )
      }, [ defaultValue ] )*/

      return <div ref={ containerRef } className={ className }></div>
    },
);

export default QuillEditor
