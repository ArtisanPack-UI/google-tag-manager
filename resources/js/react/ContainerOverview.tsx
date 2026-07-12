import { useCallback, useEffect, useRef, useState } from 'react'
import {
    fetchGtmContainerOverview,
    GtmContainerOverviewError,
    type FetchContainerOverviewOptions,
    type GtmContainerOverviewData,
} from '../shared/container-overview'

export type { GtmContainerOverviewData }

export interface ContainerOverviewProps {
    accountId: string
    containerId: string
    workspaceId?: string | null
    baseUrl?: string
    fetchImpl?: FetchContainerOverviewOptions['fetchImpl']
}

export function ContainerOverview(props: ContainerOverviewProps): JSX.Element {
    const { accountId, containerId, workspaceId = null, baseUrl, fetchImpl } = props

    const [data, setData] = useState<GtmContainerOverviewData | null>(null)
    const [errorMessage, setErrorMessage] = useState<string | null>(null)
    const [errorCode, setErrorCode] = useState<string | null>(null)
    const [loading, setLoading] = useState<boolean>(false)
    const abortRef = useRef<AbortController | null>(null)

    const load = useCallback(
        async (signal: AbortSignal) => {
            setLoading(true)
            setErrorMessage(null)
            setErrorCode(null)
            try {
                const result = await fetchGtmContainerOverview({
                    accountId,
                    containerId,
                    workspaceId,
                    baseUrl,
                    fetchImpl,
                    signal,
                })
                if (signal.aborted) return
                setData(result)
            } catch (e) {
                if (signal.aborted) return
                if (e instanceof GtmContainerOverviewError) {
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

    if (errorCode === 'base_not_installed') {
        return (
            <div className="ap-gtm-container-overview__missing-base" role="alert">
                <p>{errorMessage}</p>
                <pre>
                    <code>composer require artisanpack-ui/google</code>
                </pre>
            </div>
        )
    }

    return (
        <div className="ap-gtm-container-overview">
            <header className="ap-gtm-container-overview__header">
                <h2 className="ap-gtm-container-overview__title">Container overview</h2>
                <button
                    type="button"
                    className="ap-gtm-container-overview__refresh"
                    onClick={refresh}
                    disabled={loading}
                >
                    {loading ? 'Loading…' : 'Refresh'}
                </button>
            </header>

            {errorMessage ? (
                <div className="ap-gtm-container-overview__error" role="alert">
                    {errorMessage}
                </div>
            ) : !data ? (
                <p className="ap-gtm-container-overview__empty">No container data yet.</p>
            ) : (
                <>
                    <dl className="ap-gtm-container-overview__meta">
                        <MetaItem label="Name" value={data.container.name} />
                        <MetaItem label="Public ID" value={data.container.publicId} code />
                        <MetaItem label="Workspace" value={data.workspace.name} />
                        <MetaItem
                            label="Last published version"
                            value={
                                data.latestVersion
                                    ? data.latestVersion.name ||
                                      `Version ${data.latestVersion.containerVersionId}`
                                    : 'Never published'
                            }
                        />
                    </dl>

                    <dl className="ap-gtm-container-overview__counts">
                        <Tile label="Tags" value={data.counts.tags} />
                        <Tile label="Triggers" value={data.counts.triggers} />
                        <Tile label="Variables" value={data.counts.variables} />
                    </dl>
                </>
            )}
        </div>
    )
}

function MetaItem({ label, value, code = false }: { label: string; value: string; code?: boolean }): JSX.Element {
    return (
        <div className="ap-gtm-container-overview__meta-item">
            <dt>{label}</dt>
            <dd>{code ? <code>{value}</code> : value}</dd>
        </div>
    )
}

function Tile({ label, value }: { label: string; value: number }): JSX.Element {
    return (
        <div className="ap-gtm-container-overview__tile">
            <dt>{label}</dt>
            <dd>{new Intl.NumberFormat().format(value)}</dd>
        </div>
    )
}
