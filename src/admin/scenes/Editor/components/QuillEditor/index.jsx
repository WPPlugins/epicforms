import React, { forwardRef, useEffect, useLayoutEffect, useRef } from 'react'
import Quill from 'quill'
import { Mention, MentionBlot } from 'quill-mention'

import 'quill/dist/quill.snow.css'

// Editor is an uncontrolled React component
const QuillEditor = forwardRef(
    ({ className, readOnly, defaultValue, onChange, tags }, ref) => {
      const containerRef = useRef( null )
      const defaultValueRef = useRef( defaultValue )
      const onChangeRef = useRef( onChange )

      useLayoutEffect(() => {
        onChangeRef.current = onChange
      })

      useEffect(() => {
        ref.current?.enable(!readOnly)
      }, [ref, readOnly])

      useEffect(() => {
        const container = containerRef.current
        const editorContainer = container.appendChild(
            container.ownerDocument.createElement('div'),
        )

        // We register 'mentions' only if tag are provided.
        tags && Quill.register( { 'blots/mention': MentionBlot, 'modules/mention': Mention } )

        let formats = [ 'header', 'bold', 'italic', 'underline', 'strike', 'blockquote', 'list' ];
        tags && formats.push('mention')

        const quill = new Quill(editorContainer, {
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

        ref.current = quill

        if ( defaultValueRef.current ) {
          quill.clipboard.dangerouslyPasteHTML( 0, defaultValueRef.current )
        }

        quill.on(Quill.events.TEXT_CHANGE, (...args) => {
          onChangeRef.current?.( ( { target: { value: quill.getSemanticHTML() } } ) )
        })

        return () => {
          ref.current = null
          container.innerHTML = ''
        };
      }, [ref])

      return <div ref={ containerRef } className={ className }></div>
    },
);

export default QuillEditor