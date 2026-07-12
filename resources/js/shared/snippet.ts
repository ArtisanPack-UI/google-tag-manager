/**
 * Shared client-side Google Tag Manager snippet installer used by the
 * React and Vue components. Framework-agnostic; call
 * `installGtmSnippet(...)` once per app to inject the standard GTM head
 * script.
 */

export interface InstallGtmOptions {
    /** The GTM container ID (e.g. "GTM-XXXXXXX"). */
    containerId: string
    /**
     * Name of the dataLayer variable. Defaults to `dataLayer`.
     * Only override this when your app already uses a custom name.
     */
    dataLayerName?: string
}

declare global {
    interface Window {
        dataLayer?: unknown[]
    }
}

/**
 * Whether the current environment can run the GTM snippet — safe to
 * call from SSR because it does not touch `window`.
 */
export function canInstallGtm(): boolean {
    return typeof window !== 'undefined' && typeof document !== 'undefined'
}

/**
 * Install the standard GTM head snippet with the given container ID.
 *
 * Multiple calls with the same container ID are a no-op; the snippet is
 * only injected once per page.
 *
 * Note: the corresponding `<noscript>` iframe is a body-level fallback
 * for users with JavaScript disabled. Since this function only runs when
 * JS is enabled, it does NOT inject the noscript block — server-side
 * rendering (Blade directive) is the right place for that.
 */
export function installGtmSnippet(options: InstallGtmOptions): void {
    if (!canInstallGtm()) {
        return
    }
    if (!options.containerId) {
        return
    }

    const marker = `ap-gtm-${options.containerId}`
    if (document.getElementById(marker)) {
        return
    }

    const layerName = options.dataLayerName || 'dataLayer'
    const layer = (window as unknown as Record<string, unknown[]>)[layerName] as unknown[] | undefined
    ;(window as unknown as Record<string, unknown[]>)[layerName] = layer || []
    ;((window as unknown as Record<string, unknown[]>)[layerName] as unknown[]).push({
        'gtm.start': new Date().getTime(),
        event: 'gtm.js',
    })

    const script = document.createElement('script')
    script.async = true
    script.id = marker
    const dl = layerName !== 'dataLayer' ? `&l=${encodeURIComponent(layerName)}` : ''
    script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(options.containerId)}${dl}`
    document.head.appendChild(script)
}
