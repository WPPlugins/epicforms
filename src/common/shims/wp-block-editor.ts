const blockEditor = (window as any).wp?.blockEditor
if (!blockEditor) throw new Error('EpicForms: wp.blockEditor must load before EpicForms bundles')

export default blockEditor
export const { InspectorControls, PanelColorSettings, useBlockProps, BlockControls, RichText, MediaUpload } = blockEditor
