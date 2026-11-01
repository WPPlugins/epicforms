import React from 'react'
import LogoSVG from '../../images/logo.svg?react'

export default function PickAForm ({
    options,
    onChange,
    error = null,
}) {
  return (
    <div
      style={{
        display: 'flex',
        flexDirection: 'column',
        width: '100%',
        height: '280px',
        alignItems: 'center',
        justifyContent: 'center',
        background: `url(${LogoSVG}) no-repeat center center`,
        backgroundSize: '150px',
        border: '1px solid #000',
      }}
    >
      <LogoSVG
        style={{
          width: '120px',
          height: '120px',
          filter: 'invert(41%) sepia(97%) saturate(7492%) hue-rotate(346deg) brightness(102%) contrast(104%)',
          marginBottom: '20px',
        }}
      />
      { error ? (
        <p role="alert" style={{ maxWidth: '300px', margin: 0, textAlign: 'center' }}>
          { error }
        </p>
      ) : (
      <div>
        <select
          style={{
            width: '300px',
            backgroundColor: '#fff',
            border: '1px solid #000',
          }}
          onChange={(e) => {
            const value = e.target.value
            if (onChange) {
              onChange(value)
            }
          }}
        >
          <option value="">Pick a Form</option>
          {options.map((option) => (
            <option key={option.value} value={option.value}>{option.label}</option>
          ))}
        </select>
      </div>
      ) }
    </div>
  )
}
