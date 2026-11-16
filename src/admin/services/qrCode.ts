import QRCode from 'qrcode'

/* Draws `text` as a QR code in the browser (nothing leaves the page) and saves
   it as a PNG named `fileName`. */
export async function downloadQrCode( text: string, fileName: string ): Promise<void> {
  const url = await QRCode.toDataURL( text, { width: 1024, margin: 2, errorCorrectionLevel: 'M' } )
  const link = document.createElement( 'a' )
  link.href = url
  link.download = fileName
  document.body.appendChild( link )
  link.click()
  document.body.removeChild( link )
}
