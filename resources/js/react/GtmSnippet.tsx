import { useEffect } from 'react'
import { installGtmSnippet, type InstallGtmOptions } from '../shared/snippet'

/**
 * React component that injects the GTM head snippet once on mount.
 *
 * The equivalent of the `@gtmSnippet` Blade directive for React apps:
 *
 * ```tsx
 * <GtmSnippet containerId="GTM-XXXXXXX" />
 * ```
 *
 * The `<noscript>` body fallback is not rendered here — GTM's noscript
 * iframe only benefits JS-disabled users, and this component never runs
 * in that case. Server-render the noscript block via the Blade
 * directive, or add your own `<noscript>` where you mount this.
 */
export function GtmSnippet(props: InstallGtmOptions): null {
    useEffect(() => {
        installGtmSnippet(props)
    }, [props.containerId, props.dataLayerName])

    return null
}
