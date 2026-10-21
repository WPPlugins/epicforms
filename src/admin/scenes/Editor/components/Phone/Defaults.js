export const properties = {
  label: 'Phone Number',
  showLabel: true,
  mask: '+9 (999) 999-9999',
  alwaysShowMask: true,
  maskPlaceholder: '_',
  hint: 'Enter your phone number, including country code if applicable.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please enter your phone number before submitting.',
  errorWrongData: 'The phone number you entered doesn’t look valid. Please check and try again.',
}

export const layout = {
  x: 0,
  y: 99999,
  w: 24,
  h: 27,
  i: null,
  minH: 27
}

export default {
  properties,
  layout
}
