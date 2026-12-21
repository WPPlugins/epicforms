import React, { ReactNode } from 'react'

export interface KitColumn {
  key: string
  label: string
  numeric?: boolean
}

/**
 * A plain table. Numeric columns are right-aligned, and a 0 in them is grey.
 * It scrolls sideways on a narrow screen.
 *
 * @since 1.7.0
 */
export default function DataTable ( { columns, rows }: { columns: KitColumn[], rows: Record<string, ReactNode>[] } ) {
  return (
    <div className="ef-table-wrap">
      <table className="ef-table">
        <thead>
          <tr>
            { columns.map( c => <th key={ c.key } className={ c.numeric ? 'ef-num' : undefined }>{ c.label }</th> ) }
          </tr>
        </thead>
        <tbody>
          { rows.map( ( row, i ) => (
            <tr key={ i }>
              { columns.map( c => (
                <td key={ c.key } className={ c.numeric ? 'ef-num' + ( 0 === row[ c.key ] ? ' ef-zero' : '' ) : undefined }>
                  { row[ c.key ] }
                </td>
              ) ) }
            </tr>
          ) ) }
        </tbody>
      </table>
    </div>
  )
}
