/**
 * Runtime resolver for the package's HTTP route URLs.
 *
 * Host apps expose the route URLs to the browser by rendering the
 * `@gtmRoutes` Blade directive somewhere in their layout. That directive
 * emits a `window.__apGtmRoutes` global built from Laravel's named
 * routes, which respects `google-tag-manager.routes.prefix` and any
 * host-side `Route::name(...)->prefix(...)` overrides.
 *
 * This resolver falls back to the shipped defaults so consumers that
 * skip the directive keep working under the default prefix.
 */

export type GtmRouteName = 'containerOverview' | 'tags'

interface GtmRoutesGlobal {
    containerOverview?: string
    tags?: string
}

const DEFAULTS: Required<GtmRoutesGlobal> = {
    containerOverview: '/google-tag-manager/container-overview',
    tags: '/google-tag-manager/tags',
}

export function resolveGtmRoute(name: GtmRouteName): string {
    if (typeof window !== 'undefined') {
        const injected = (window as unknown as { __apGtmRoutes?: GtmRoutesGlobal }).__apGtmRoutes
        const candidate = injected?.[name]
        if (typeof candidate === 'string' && candidate.length > 0) {
            return candidate
        }
    }

    return DEFAULTS[name]
}
