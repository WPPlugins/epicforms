export const properties = {
  label: 'Confirmation',
  showLabel: true,
  legal: '<p>Please read and accept the following terms before continuing.</p><p>By checking this box, you agree to our <strong>Terms and Conditions</strong> and <strong>Privacy Policy</strong>.</p>',
  confirm: 'I agree to the terms',
  hint: 'Check the box to confirm your consent.',
  showHint: true,
  tag: '',
  required: true,
  errorEmptyData: 'You must confirm your consent before proceeding.',
}

export const layout = {
  x: 0,
  y: 99999,
  w: 24,
  h: 30,
  i: null,
  minH: 30
}

export default {
  properties,
  layout
}