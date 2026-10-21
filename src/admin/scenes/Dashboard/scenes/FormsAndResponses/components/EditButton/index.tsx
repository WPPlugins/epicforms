import React from 'react'
import { useNavigate } from 'react-router'

import EditSVG from '../../../../../../images/edit.svg?react'

type EditButtonProps = {
  className: string,
  form: string,
}

/**
 *
 * @param className
 * @param form      Form UID
 * @param onSuccess
 * @constructor
 */
export default function EditButton({ className, form }: EditButtonProps) {

  const navigate = useNavigate()

  const handleClick = (e: React.MouseEvent<HTMLButtonElement>) => {
    e.preventDefault()
    navigate( `/editor/${ form }/fields` )
  }

  return (
    <button
      className={ className }
      onClick={ handleClick }
    >
      <EditSVG/>
    </button>
  )
}
