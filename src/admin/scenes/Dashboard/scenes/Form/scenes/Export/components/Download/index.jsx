import React from 'react'
import { __ } from '@wordpress/i18n'

import { downloadFile } from '../../../../../../../../services/download'

export default function Download ({ exportData }) {
  return exportData.uid && exportData.filename
    ? <a
        href={ exportData.download }
        className="ef-link"
        download
        onClick={ e => { e.preventDefault(); downloadFile( exportData.download, exportData.filename ) } }
      >{ __( 'Download', 'epicforms' ) }</a>
    : <span className="ef-muted">{ __( 'Preparing…', 'epicforms' ) }</span>
}
