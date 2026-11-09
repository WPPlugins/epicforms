// Choices of the File field's settings. Every type here is one the server
// accepts by default (Epicformbuilder_Services_File_Types); a field can only
// narrow that list, never widen it.
export const SIZES = [
  { value: 1048576, label: '1 MB' },
  { value: 3145728, label: '3 MB' },
  { value: 5242880, label: '5 MB' },
  { value: 10485760, label: '10 MB' },
  { value: 20971520, label: '20 MB' },
  { value: 52428800, label: '50 MB' },
  { value: 104857600, label: '100 MB' },
]

export const TOTAL_SIZES = [
  { value: 10485760, label: '10 MB' },
  { value: 20971520, label: '20 MB' },
  { value: 52428800, label: '50 MB' },
  { value: 104857600, label: '100 MB' },
  { value: 209715200, label: '200 MB' },
  { value: 524288000, label: '500 MB' },
  { value: 1073741824, label: '1 GB' },
]

export const FILE_TYPES = [
  { value: 'image/*', label: 'Images (PNG, JPEG, GIF, WebP, HEIC, …)' },
  { value: 'application/pdf', label: 'PDF documents (.pdf)' },
  { value: '.doc', label: 'Word (.doc)' },
  { value: '.docx', label: 'Word (.docx)' },
  { value: '.xls', label: 'Excel (.xls)' },
  { value: '.xlsx', label: 'Excel (.xlsx)' },
  { value: '.ppt', label: 'PowerPoint (.ppt)' },
  { value: '.pptx', label: 'PowerPoint (.pptx)' },
  { value: '.odt', label: 'OpenDocument text (.odt)' },
  { value: '.ods', label: 'OpenDocument spreadsheet (.ods)' },
  { value: 'text/plain', label: 'Plain text (.txt)' },
  { value: '.csv', label: 'CSV (.csv)' },
  { value: '.rtf', label: 'Rich text (.rtf)' },
  { value: '.zip', label: 'ZIP archives (.zip)' },
  { value: 'audio/*', label: 'Audio (MP3, M4A, WAV)' },
  { value: 'video/*', label: 'Video (MP4, MOV, AVI)' },
]

/** "10 MB", "1.5 GB": a byte count as the settings show it. */
export function formatBytes( bytes: number ): string {
  if ( ! Number.isFinite( bytes ) || bytes <= 0 ) return '0 B'
  const units = [ 'B', 'KB', 'MB', 'GB', 'TB' ]
  let value = bytes
  let unit = 0
  while ( value >= 1024 && unit < units.length - 1 ) {
    value /= 1024
    unit++
  }
  return `${ Number( value.toFixed( 1 ) ) } ${ units[ unit ] }`
}
