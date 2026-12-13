<script module>
    import App from '@/layouts/App.svelte';

    export const layout = (h, page) => {
        return h(App, { title: 'MCP' }, [page]);
    };
</script>

<script lang="ts">
    import type { McpConnection } from '@/types';
    import Header from '@/components/solior/Header.svelte';
    import Main from '@/layouts/partials/Main.svelte';
    import Button from '@/components/solior/Button.svelte';
    import Check from '@/icons/16/solid/Check.svelte';
    import ClipboardDocument from '@/icons/16/solid/ClipboardDocument.svelte';
    import Trash from '@/icons/16/solid/Trash.svelte';
    import { router } from '@inertiajs/svelte';

    let { mcpUrl, connections }: { mcpUrl: string; connections: McpConnection[] } = $props();

    let copied = $state(false);
    let revokingId = $state<string | null>(null);

    async function handleCopyUrl() {
        try {
            await navigator.clipboard.writeText(mcpUrl);
            copied = true;
            setTimeout(() => {
                copied = false;
            }, 2000);
        } catch {
            // Clipboard API may be unavailable on non-HTTPS origins.
        }
    }

    function handleRevoke(clientId: string) {
        if (revokingId) {
            return;
        }

        revokingId = clientId;

        router.delete(route('settings.mcp.destroy', clientId), {
            preserveScroll: true,
            onFinish: () => {
                revokingId = null;
            },
        });
    }

    function formatDate(iso: string | null): string {
        if (!iso) {
            return '';
        }

        return new Date(iso).toLocaleDateString(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        });
    }
</script>

<Header heading="MCP" />

<Main>
    <div class="max-w-2xl space-y-10">
        <section>
            <h2 class="text-base font-semibold text-neutral-950 dark:text-white">Server Endpoint</h2>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                Add this URL in an OAuth 2.1 MCP client (such as Claude, Cursor, or VS Code). You will choose which workspace and access level to
                grant during authorization.
            </p>

            <div class="mt-4 flex items-center gap-2">
                <code
                    class="flex-1 truncate rounded-md bg-neutral-100 px-3 py-2 font-mono text-sm text-neutral-900 ring ring-neutral-200 dark:bg-neutral-900 dark:text-neutral-100 dark:ring-neutral-800"
                >
                    {mcpUrl}
                </code>
                <Button onclick={handleCopyUrl}>
                    {#if copied}
                        <Check /> Copied
                    {:else}
                        <ClipboardDocument /> Copy
                    {/if}
                </Button>
            </div>
        </section>

        <section>
            <h2 class="text-base font-semibold text-neutral-950 dark:text-white">Connected Clients</h2>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                Each client can only access the single workspace approved during OAuth authorization.
            </p>

            {#if connections.length === 0}
                <div
                    class="mt-4 rounded-xl border border-dashed border-neutral-300 px-6 py-10 text-center text-sm text-neutral-600 dark:border-neutral-800 dark:text-neutral-400"
                >
                    No MCP clients connected yet.
                </div>
            {:else}
                <ul class="mt-4 divide-y divide-neutral-200 rounded-xl ring ring-neutral-200 dark:divide-neutral-800 dark:ring-neutral-800">
                    {#each connections as connection (connection.clientId)}
                        <li class="flex items-center justify-between gap-3 px-4 py-3.5">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-sm font-medium text-neutral-950 dark:text-white">
                                        {connection.clientName}
                                    </span>
                                    <span
                                        class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                    >
                                        {connection.workspaceTitle}
                                    </span>
                                    <span
                                        class={connection.canWrite
                                            ? 'rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700 dark:bg-primary-950/60 dark:text-primary-300'
                                            : 'rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'}
                                    >
                                        {connection.canWrite ? 'Read & Write' : 'Read-only'}
                                    </span>
                                </div>
                                {#if connection.authorizedAt}
                                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        Connected {formatDate(connection.authorizedAt)}
                                    </p>
                                {/if}
                            </div>

                            <Button
                                plain
                                onclick={() => handleRevoke(connection.clientId)}
                                disabled={revokingId === connection.clientId}
                                class="shrink-0 text-red-600 hover:text-red-700 dark:text-red-400 icon:text-red-600 hover:icon:text-red-700 dark:icon:text-red-400"
                            >
                                <Trash /> Revoke
                            </Button>
                        </li>
                    {/each}
                </ul>
            {/if}
        </section>
    </div>
</Main>
