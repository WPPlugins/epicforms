const i18n = (window as any).wp?.i18n
if (!i18n) throw new Error('EpicForms: wp.i18n must load before EpicForms bundles')

export default i18n
export const { __, _x, _n, _nx, sprintf, setLocaleData, isRTL, hasTranslation } = i18n
