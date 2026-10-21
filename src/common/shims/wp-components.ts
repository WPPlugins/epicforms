const components = (window as any).wp?.components
if (!components) throw new Error('EpicForms: wp.components must load before EpicForms bundles')

export default components
export const {
  BaseControl, Flex, FlexBlock, FlexItem, PanelBody, PanelRow, SelectControl, TextControl,
  ToggleControl, RangeControl, Button, Spinner, Notice, Tooltip, Icon, Dropdown, __experimentalUnitControl,
} = components
