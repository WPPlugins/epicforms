import React from 'react'

import { downloadFile } from '../../../../../../../../services/download'

export default function Download ({ exportData }) {
  return (
      exportData.uid && exportData.filename
          ? <a
              href={ exportData.download }
              className="btn btn__exported-small"
              download
              onClick={ e => { e.preventDefault(); downloadFile( exportData.download, exportData.filename ) } }
            >Download</a>
          : <button className="btn btn__exported-small">Loading ... </button>
  );
}
