const blocks = (window as any).wp?.blocks
if (!blocks) throw new Error('EpicForms: wp.blocks must load before EpicForms bundles')

export default blocks
export const { registerBlockType, createBlock, getBlockType, unregisterBlockType, getBlockTypes } = blocks
