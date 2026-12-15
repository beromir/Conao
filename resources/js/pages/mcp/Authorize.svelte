<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Auth from '@/layouts/Auth.svelte';
    import Button from '@/components/solior/Button.svelte';
    import Field from '@/components/solior/Field.svelte';
    import FieldGroup from '@/components/solior/FieldGroup.svelte';
    import Label from '@/components/solior/Label.svelte';

    interface AuthorizeClient {
        id: string;
        name: string;
        redirectUri: string | null;
    }

    interface WorkspaceOption {
        id: number;
        title: string;
    }

    let {
        client,
        userEmail,
        state: oauthState,
        authToken,
        csrfToken,
        approveUrl,
        denyUrl,
        workspaces,
        defaultWorkspaceId,
    }: {
        client: AuthorizeClient;
        userEmail: string;
        state: string;
        authToken: string;
        csrfToken: string;
        approveUrl: string;
        denyUrl: string;
        workspaces: WorkspaceOption[];
        defaultWorkspaceId: number | null;
    } = $props();

    let selectedWorkspaceId = $state(defaultWorkspaceId ?? workspaces[0]?.id ?? '');
    let accessLevel = $state<'read' | 'write'>('read');

    let errors = $derived(Object.values((page.props.errors as Record<string, string> | undefined) ?? {}));
</script>

<Auth title={`Authorize ${client.name}`} heading={`Authorize ${client.name}`}>
    <p class="mb-6 text-sm text-neutral-600 dark:text-neutral-400">
        Signed in as <span class="font-medium text-neutral-900 dark:text-neutral-200">{userEmail}</span>.
    </p>

    {#if errors.length > 0}
        <div class="mb-6 rounded-lg bg-red-50 p-3 text-sm text-red-700 ring ring-red-200 dark:bg-red-950/50 dark:text-red-300 dark:ring-red-900">
            <ul class="list-disc space-y-1 pl-4">
                {#each errors as error (error)}
                    <li>{error}</li>
                {/each}
            </ul>
        </div>
    {/if}

    <!-- Native POST forms avoid XHR/CORS failures when Passport redirects to external OAuth redirect_uris or custom schemes. -->
    <form method="POST" action={approveUrl} id="mcp-approve-form">
        <input type="hidden" name="_token" value={csrfToken} />
        <input type="hidden" name="state" value={oauthState} />
        <input type="hidden" name="auth_token" value={authToken} />

        <FieldGroup>
            <Field id="workspace-id">
                {#snippet children(id?: string)}
                    <Label>Workspace</Label>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">
                        This client will only be able to access tasks, lists, and groups inside this workspace.
                    </p>
                    <select
                        {id}
                        name="workspace_id"
                        bind:value={selectedWorkspaceId}
                        required
                        class="mt-1 block w-full rounded-md bg-white px-3 py-2 text-sm text-neutral-900 shadow-xs ring ring-neutral-300 focus:outline-2 focus:outline-offset-2 focus:outline-neutral-900 dark:bg-neutral-900 dark:text-white dark:ring-neutral-700 dark:focus:outline-neutral-50"
                    >
                        {#each workspaces as workspace (workspace.id)}
                            <option value={workspace.id}>{workspace.title}</option>
                        {/each}
                    </select>
                {/snippet}
            </Field>

            <fieldset>
                <legend class="block text-sm font-medium text-neutral-900 dark:text-white">Access level</legend>
                <div class="mt-2 space-y-2.5">
                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg bg-white p-3 ring ring-neutral-300/80 has-[:checked]:ring-2 has-[:checked]:ring-neutral-900 dark:bg-neutral-900 dark:ring-neutral-700 dark:has-[:checked]:ring-neutral-50"
                    >
                        <input
                            type="radio"
                            name="access_level"
                            value="read"
                            bind:group={accessLevel}
                            class="mt-1 size-4 accent-neutral-900 dark:accent-neutral-50"
                        />
                        <div>
                            <span class="block text-sm font-medium text-neutral-950 dark:text-white">Read-only</span>
                            <span class="block text-xs text-neutral-600 dark:text-neutral-400">
                                Browse lists, groups, Inbox, Today, Upcoming, and task details.
                            </span>
                        </div>
                    </label>

                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg bg-white p-3 ring ring-neutral-300/80 has-[:checked]:ring-2 has-[:checked]:ring-neutral-900 dark:bg-neutral-900 dark:ring-neutral-700 dark:has-[:checked]:ring-neutral-50"
                    >
                        <input
                            type="radio"
                            name="access_level"
                            value="write"
                            bind:group={accessLevel}
                            class="mt-1 size-4 accent-neutral-900 dark:accent-neutral-50"
                        />
                        <div>
                            <span class="block text-sm font-medium text-neutral-950 dark:text-white">Read &amp; Write</span>
                            <span class="block text-xs text-neutral-600 dark:text-neutral-400">
                                Also create, edit, move, and complete tasks and checklist items, and manage groups.
                            </span>
                        </div>
                    </label>
                </div>
            </fieldset>
        </FieldGroup>
    </form>

    <div class="mt-8 flex items-center gap-3">
        <form method="POST" action={denyUrl} class="flex-1">
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="_method" value="DELETE" />
            <input type="hidden" name="state" value={oauthState} />
            <input type="hidden" name="client_id" value={client.id} />
            <input type="hidden" name="auth_token" value={authToken} />
            <Button type="submit" class="w-full">Cancel</Button>
        </form>

        <Button type="submit" form="mcp-approve-form" color="primary" class="flex-1">Authorize</Button>
    </div>

    {#snippet footer()}
        {#if client.redirectUri}
            <span class="text-xs break-all text-neutral-500 dark:text-neutral-400">
                Redirects to {client.redirectUri}
            </span>
        {/if}
    {/snippet}
</Auth>
