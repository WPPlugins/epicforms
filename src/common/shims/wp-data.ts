const data = (window as any).wp?.data
if (!data) throw new Error('EpicForms: wp.data must load before EpicForms bundles')

export default data
export const {
  select, dispatch, useSelect, useDispatch, subscribe, register, registerStore, createReduxStore, resolveSelect,
} = data
