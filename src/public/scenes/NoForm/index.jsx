import LogoSVG from '../../images/logo.svg?react'

export default function NoForm ({ message = 'This form isn\'t available right now.' }) {
  return (
    <div
      style={{
        display: 'flex',
        width: '100%',
        height: '300px',
        alignItems: 'center',
        justifyContent: 'center',
        border: '1px solid #000',
      }}
    >
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <LogoSVG
          style={{
            width: '120px',
            height: '120px',
            filter: 'invert(41%) sepia(97%) saturate(7492%) hue-rotate(346deg) brightness(102%) contrast(104%)'
          }}
        />
        <span style={{
          color: '#000',
          fontSize: '26px',
          textAlign: 'center'
        }}>
          { message }
        </span>
      </div>
    </div>
  )
}
