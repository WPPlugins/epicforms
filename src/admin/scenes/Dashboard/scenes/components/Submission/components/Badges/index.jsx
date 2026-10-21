import React from 'react'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

/* Card-level badges (e.g. a payment amount) contributed by add-ons through
   their editor part's `Badge`. Each badge sees every field of the submission,
   because some need a sibling's value (a currency from another field). A
   badge that returns null renders nothing, so no empty wrapper is emitted;
   badges style themselves with the core `.submission__badge` class. */
export default function Badges ({ fields }) {
  return Object.values(fields).map(field => {
    const Badge = PluginsLoader.getEditorPart(field.component)?.Badge
    return Badge
      ? <Badge key={ `badge_${ field.id }` } field={ field } fields={ fields } />
      : null
  })
}
