/**
 * Shared client for the Tag Manager container overview HTTP endpoint.
 * Consumed by the React and Vue components so both frameworks talk to
 * the exact shape the server serialises.
 */

import { resolveGtmRoute } from './routes'

export interface GtmContainerData {
    accountId: string
    containerId: string
    publicId: string
    name: string
    path: string
    usageContext: string[]
}

export interface GtmWorkspaceData {
    accountId: string
    containerId: string
    workspaceId: string
    name: string
    path: string
}

export interface GtmContainerVersionHeaderData {
    accountId: string
    containerId: string
    containerVersionId: string
    name: string
    deleted: boolean
}

export interface GtmContainerOverviewData {
    container: GtmContainerData
    workspace: GtmWorkspaceData
    counts: {
        tags: number
        triggers: number
        variables: number
    }
    latestVersion: GtmContainerVersionHeaderData | null
}

export interface FetchContainerOverviewOptions {
    /**
     * Base URL for the container overview endpoint. Defaults to the URL
     * exposed by the `@gtmRoutes` Blade directive (or the shipped
     * `/google-tag-manager/container-overview` prefix when the directive
     * is absent).
     */
    baseUrl?: string
    /** Numeric account ID. */
    accountId: string
    /** Numeric container ID. */
    containerId: string
    /** Optional numeric workspace ID; falls back to the container's first workspace. */
    workspaceId?: string | null
    /** Optional fetch instance override, useful for SSR / testing. */
    fetchImpl?: typeof fetch
    /** Optional AbortSignal to cancel the request. */
    signal?: AbortSignal
}

export class GtmContainerOverviewError extends Error {
    public readonly code: string
    public readonly status: number
    constructor(code: string, status: number, message: string) {
        super(message)
        this.name = 'GtmContainerOverviewError'
        this.code = code
        this.status = status
    }
}

/**
 * Fetch the container overview payload from the server.
 *
 * Throws {@link GtmContainerOverviewError} on any non-2xx response so
 * consumers can display code-driven UI (e.g. "connect a Google
 * account") rather than parsing raw JSON.
 */
export async function fetchGtmContainerOverview(
    options: FetchContainerOverviewOptions,
): Promise<GtmContainerOverviewData> {
    const {
        baseUrl = resolveGtmRoute('containerOverview'),
        accountId,
        containerId,
        workspaceId = null,
        fetchImpl = typeof fetch !== 'undefined' ? fetch : undefined,
        signal,
    } = options

    if (!fetchImpl) {
        throw new GtmContainerOverviewError(
            'no_fetch',
            0,
            'A global fetch implementation is not available. Pass options.fetchImpl explicitly.',
        )
    }

    const params = new URLSearchParams({
        account_id: accountId,
        container_id: containerId,
    })
    if (workspaceId) {
        params.set('workspace_id', workspaceId)
    }

    const url = `${baseUrl}?${params.toString()}`
    const response = await fetchImpl(url, {
        headers: { Accept: 'application/json' },
        signal,
        credentials: 'same-origin',
    })

    if (!response.ok) {
        let code = 'http_error'
        let message = `Request failed with status ${response.status}`
        try {
            const body = (await response.json()) as { error?: string; message?: string }
            if (body?.error) code = body.error
            if (body?.message) message = body.message
        } catch {
            /* body wasn't JSON — keep the defaults */
        }
        throw new GtmContainerOverviewError(code, response.status, message)
    }

    return (await response.json()) as GtmContainerOverviewData
}
