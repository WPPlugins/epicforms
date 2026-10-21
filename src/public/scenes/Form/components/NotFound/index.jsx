import React from 'react'

export default function NotFound ( {
  text = 'The plugin you are trying to use is not installed or has been removed.',
} ) {
  return (
    <div className="w-full border border-gray-300 rounded px-3 py-2">
      { text }
    </div>
  )
}
