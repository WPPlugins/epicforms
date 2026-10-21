import React from 'react'

import DuplicateSVG from '../../../../../../images/duplicate.svg?react'

import usePopup from '../../../../../../hooks/Popup'

type CopyFormProps = {
  className: string,
  form: {
    uid: string,
    title: string,
    description: string
  },
  onSuccess: ( form: any ) => void
}

export default function CopyForm({ className, form, onSuccess }: CopyFormProps ) {
  const { openPopup } = usePopup()

  const handleClick = ( e: React.MouseEvent<HTMLAnchorElement>) => {
    e.preventDefault()
    openPopup({
      type: 'copy-form',
      uid: form.uid,
      title: form.title,
      description: form.description,
      onSuccess
    })
  }

  return (
    <a
      href="#duplicate"
      className={ className }
      onClick={ handleClick }
    >
      <DuplicateSVG/>
    </a>
  )
}