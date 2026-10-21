import React from 'react'
import * as dateFns from 'date-fns'
import { fromZonedTime } from 'date-fns-tz'

import { realtimeExportSubmissions } from '../../../../../../../../services/api'
import usePopup from '@epicformbuilder/admin/hooks/Popup'

type ProgressProps = {
  uid: string,
  type: 'csv',
  from: Date,
  to: Date,
  children: React.ReactNode,
  addExportedToList: (start: number, limit: number) => Promise<void>,
}

export default function Progress ( { uid, type, from, to, addExportedToList, children }: ProgressProps ) {

  const { openPopup, closePopup } = usePopup<'export-progress'>()

  const handleClick = async ( e: React.MouseEvent<HTMLAnchorElement> ) => {

    const response = await realtimeExportSubmissions(
        uid,
        type,
        dateFns.format( fromZonedTime( from, window.__EPICFORMBUILDER__.__USER__.settings.timezone), 'yyyy-MM-dd' ),
        dateFns.format( fromZonedTime( to, window.__EPICFORMBUILDER__.__USER__.settings.timezone), 'yyyy-MM-dd' )
    )

    const reader = response.body?.getReader();
    const decoder = new TextDecoder( "utf-8" );

    while (reader) {
      const { done, value } = await reader.read();
      if ( done ) {
        addExportedToList(0, 1)
        setTimeout( closePopup, 1000 )
        break
      }

      const lines = decoder.decode( value, { stream: true } ).split( "\n" )
      const line = lines[ lines.length - 2 ]?.trim() || ''

      if ( ! line ) {
        continue
      }

      try {
        const { status, progress } = JSON.parse( line )
        openPopup( { type: "export-progress", status, progress } )

        // For better UX, we add a pause when updating the popup with new data.
        if ( 'exporting' !== status ) {
          // Wait for 1 second before the next iteration
          await new Promise( resolve => setTimeout( resolve, 500 ) );
        }
      } catch (e) {
        console.error( "Invalid JSON:", line )
      }
    }
  }

  return (
    <a className="btn btn__exported" onClick={ handleClick }>
      { children }
    </a>
  )
}
