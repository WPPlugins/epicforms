// Build-time shim: `react`, `react-dom`, `react-dom/client`, `@wordpress/element`
// all alias here so the ESM output has no bare specifiers (no import map). Reads the
// WordPress-provided React global, which the classic `wp-element` script sets up first.
const el = (window as any).wp?.element
if (!el) throw new Error('EpicForms: wp.element (WordPress React) must load before EpicForms bundles')

export default el
export const {
  // core React
  createElement, cloneElement, Fragment, StrictMode, isValidElement, createRef, forwardRef, memo,
  Children, Component, PureComponent, createContext, lazy, Suspense, startTransition,
  // hooks (incl. the React-18 set third-party deps pull in: react-redux, primereact, floating-ui)
  useState, useEffect, useLayoutEffect, useMemo, useRef, useCallback, useContext, useReducer, useId,
  useImperativeHandle, useSyncExternalStore, useInsertionEffect, useDebugValue, useTransition, useDeferredValue,
  // react-dom (wp.element re-exports these)
  createPortal, render, hydrate, createRoot, hydrateRoot, flushSync, findDOMNode, unmountComponentAtNode,
} = el

// @dnd-kit (and some others) import react-dom's `unstable_batchedUpdates`. React 18
// batches automatically, so a pass-through is a safe fallback if wp.element omits it.
export const unstable_batchedUpdates =
  el.unstable_batchedUpdates ?? ( ( cb: ( arg?: unknown ) => unknown, arg?: unknown ) => cb( arg ) )
