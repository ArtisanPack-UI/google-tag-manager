import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import {
    fetchGtmTagList,
    GtmTagListError,
    type FetchTagListOptions,
    type GtmTag,
    type GtmTagListData,
} from '../shared/tag-list'

export type { GtmTag, GtmTagListData }

export interface TagListProps {
    accountId: string
    containerId: string
    workspaceId: string
    baseUrl?: string
    fetchImpl?: FetchTagListOptions['fetchImpl']
    perPage?: number
}

type SortColumn = 'name' | 'type' | 'status'

interface SortState {
    column: SortColumn
    direction: 'asc' | 'desc'
}

const DEFAULT_SORT: SortState = { column: 'name', direction: 'asc' }

export function TagList(props: TagListProps): JSX.Element {
    const { accountId, containerId, workspaceId, baseUrl, fetchImpl, perPage = 10 } = props

    const [data, setData] = useState<GtmTagListData | null>(null)
    const [errorMessage, setErrorMessage] = useState<string | null>(null)
    const [errorCode, setErrorCode] = useState<string | null>(null)
    const [loading, setLoading] = useState<boolean>(false)
    const [sort, setSort] = useState<SortState>(DEFAULT_SORT)
    const [page, setPage] = useState<number>(1)
    const abortRef = useRef<AbortController | null>(null)

    const load = useCallback(
        async (signal: AbortSignal) => {
            setLoading(true)
            setErrorMessage(null)
            setErrorCode(null)
            try {
                const result = await fetchGtmTagList({
                    accountId,
                    containerId,
                    workspaceId,
                    baseUrl,
                    fetchImpl,
                    signal,
                })
                if (signal.aborted) return
                setData(result)
                setPage(1)
            } catch (e) {
                if (signal.aborted) return
                if (e instanceof GtmTagListError) {
                    setErrorCode(e.code)
                    setErrorMessage(e.message)
                } else if (e instanceof Error) {
                    setErrorMessage(e.message)
                }
            } finally {
                if (!signal.aborted) {
                    setLoading(false)
                }
            }
        },
        [accountId, containerId, workspaceId, baseUrl, fetchImpl],
    )

    const refresh = useCallback((): void => {
        abortRef.current?.abort()
        const controller = new AbortController()
        abortRef.current = controller
        load(controller.signal)
    }, [load])

    useEffect(() => {
        refresh()
        return () => abortRef.current?.abort()
    }, [refresh])

    const sortedTags = useMemo(() => sortTags(data?.tags ?? [], sort), [data, sort])
    const totalPages = Math.max(1, Math.ceil(sortedTags.length / perPage))
    const visibleTags = sortedTags.slice((page - 1) * perPage, page * perPage)

    const toggleSort = (column: SortColumn): void => {
        setSort((current) => {
            if (current.column === column) {
                return { column, direction: current.direction === 'asc' ? 'desc' : 'asc' }
            }
            return { column, direction: 'asc' }
        })
        setPage(1)
    }

    if (errorCode === 'base_not_installed') {
        return (
            <div className="ap-gtm-tag-list__missing-base" role="alert">
                <p>{errorMessage}</p>
                <pre>
                    <code>composer require artisanpack-ui/google</code>
                </pre>
            </div>
        )
    }

    return (
        <div className="ap-gtm-tag-list">
            <header className="ap-gtm-tag-list__header">
                <h2 className="ap-gtm-tag-list__title">Tags</h2>
                <button
                    type="button"
                    className="ap-gtm-tag-list__refresh"
                    onClick={refresh}
                    disabled={loading}
                >
                    {loading ? 'Loading…' : 'Refresh'}
                </button>
            </header>

            {errorMessage ? (
                <div className="ap-gtm-tag-list__error" role="alert">
                    {errorMessage}
                </div>
            ) : visibleTags.length > 0 ? (
                <>
                    <table className="ap-gtm-tag-list__table">
                        <thead>
                            <tr>
                                {(['name', 'type', 'status'] as SortColumn[]).map((column) => (
                                    <th scope="col" key={column}>
                                        <button
                                            type="button"
                                            className="ap-gtm-tag-list__sort"
                                            onClick={() => toggleSort(column)}
                                            aria-sort={
                                                sort.column === column
                                                    ? sort.direction === 'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                        >
                                            {columnLabel(column)}
                                            {sort.column === column && (
                                                <span aria-hidden="true">
                                                    {sort.direction === 'asc' ? '▲' : '▼'}
                                                </span>
                                            )}
                                        </button>
                                    </th>
                                ))}
                                <th scope="col">Firing triggers</th>
                            </tr>
                        </thead>
                        <tbody>
                            {visibleTags.map((tag) => (
                                <tr key={tag.tagId}>
                                    <th scope="row">{tag.name}</th>
                                    <td>
                                        <code>{tag.type}</code>
                                    </td>
                                    <td>
                                        <span
                                            className={`ap-gtm-tag-list__status ap-gtm-tag-list__status--${tag.status}`}
                                        >
                                            {tag.status === 'paused' ? 'Paused' : 'Active'}
                                        </span>
                                    </td>
                                    <td>
                                        {tag.firingTriggers.length > 0 ? (
                                            <ul className="ap-gtm-tag-list__triggers">
                                                {tag.firingTriggers.map((trigger) => (
                                                    <li key={trigger.id}>{trigger.name}</li>
                                                ))}
                                            </ul>
                                        ) : (
                                            <span className="ap-gtm-tag-list__empty-triggers">None</span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    <nav className="ap-gtm-tag-list__pagination" aria-label="Tags pagination">
                        <button
                            type="button"
                            onClick={() => setPage((p) => Math.max(1, p - 1))}
                            disabled={page <= 1}
                        >
                            Previous
                        </button>
                        <span>
                            Page {page} of {totalPages}
                        </span>
                        <button
                            type="button"
                            onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                            disabled={page >= totalPages}
                        >
                            Next
                        </button>
                    </nav>
                </>
            ) : (
                <p className="ap-gtm-tag-list__empty">No tags in this workspace yet.</p>
            )}
        </div>
    )
}

function columnLabel(column: SortColumn): string {
    switch (column) {
        case 'name':
            return 'Name'
        case 'type':
            return 'Type'
        case 'status':
            return 'Status'
    }
}

function sortTags(tags: GtmTag[], { column, direction }: SortState): GtmTag[] {
    const modifier = direction === 'asc' ? 1 : -1
    return [...tags].sort((a, b) => a[column].localeCompare(b[column], undefined, { sensitivity: 'base' }) * modifier)
}
