/**
 * Shared client for the Tag Manager tag list HTTP endpoint. Consumed by
 * the React and Vue components so both frameworks talk to the exact
 * shape the server serialises.
 */

import { resolveGtmRoute } from './routes'

export interface GtmTagTriggerRef {
    id: string
    name: string
}

export interface GtmTag {
    tagId: string
    accountId: string
    containerId: string
    workspaceId: string
    name: string
    type: string
    status: 'active' | 'paused'
    firingTriggerIds: string[]
    blockingTriggerIds: string[]
    firingTriggers: GtmTagTriggerRef[]
    blockingTriggers: GtmTagTriggerRef[]
}

export interface GtmTagListData {
    tags: GtmTag[]
}

export interface FetchTagListOptions {
    baseUrl?: string
    accountId: string
    containerId: string
    workspaceId: string
    fetchImpl?: typeof fetch
    signal?: AbortSignal
}

export class GtmTagListError extends Error {
    public readonly code: string
    public readonly status: number
    constructor(code: string, status: number, message: string) {
        super(message)
        this.name = 'GtmTagListError'
        this.code = code
        this.status = status
    }
}

/**
 * Fetch the tag list payload from the server.
 *
 * Throws {@link GtmTagListError} on any non-2xx response so consumers
 * can display code-driven UI (e.g. "connect a Google account") rather
 * than parsing raw JSON.
 */
export async function fetchGtmTagList(options: FetchTagListOptions): Promise<GtmTagListData> {
    const {
        baseUrl = resolveGtmRoute('tags'),
        accountId,
        containerId,
        workspaceId,
        fetchImpl = typeof fetch !== 'undefined' ? fetch : undefined,
        signal,
    } = options

    if (!fetchImpl) {
        throw new GtmTagListError(
            'no_fetch',
            0,
            'A global fetch implementation is not available. Pass options.fetchImpl explicitly.',
        )
    }

    const params = new URLSearchParams({
        account_id: accountId,
        container_id: containerId,
        workspace_id: workspaceId,
    })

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
        throw new GtmTagListError(code, response.status, message)
    }

    return (await response.json()) as GtmTagListData
}
