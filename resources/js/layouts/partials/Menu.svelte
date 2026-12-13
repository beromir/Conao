<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import { dispatchCustomEvent } from '@/utils';
    import Inbox from '@/icons/20/solid/Inbox.svelte';
    import CalendarDays from '@/icons/20/solid/CalendarDays.svelte';
    import Star from '@/icons/20/solid/Star.svelte';
    import MenuItem from '@/components/MenuItem.svelte';
    import SidebarItem from '@/components/solior/SidebarItem.svelte';
    import CheckCircle from '@/icons/20/solid/CheckCircle.svelte';
    import ArchiveBox from '@/icons/20/solid/ArchiveBox.svelte';
    import Sidebar from '@/components/solior/Sidebar.svelte';
    import Plus from '@/icons/16/solid/Plus.svelte';
    import SidebarSection from '@/components/solior/SidebarSection.svelte';
    import type { TaskList, Theme, Workspace } from '@/types';
    import Button from '@/components/solior/Button.svelte';
    import Dropdown from '@/components/solior/Dropdown.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import AdjustmentsHorizontal from '@/icons/20/solid/AdjustmentsHorizontal.svelte';
    import Sun from '@/icons/16/solid/Sun.svelte';
    import Moon from '@/icons/16/solid/Moon.svelte';
    import ComputerDesktop from '@/icons/16/solid/ComputerDesktop.svelte';
    import Check from '@/icons/16/solid/Check.svelte';
    import ChevronUpDown from '@/icons/16/solid/ChevronUpDown.svelte';
    import PencilSquare from '@/icons/16/solid/PencilSquare.svelte';
    import ServerStack from '@/icons/16/solid/ServerStack.svelte';
    import Square2Stack from '@/icons/20/solid/Square2Stack.svelte';
    import { getTheme, applyTheme } from '@/utils/localSettings';
    import DropdownDivider from '@/components/solior/DropdownDivider.svelte';
    import ArrowRightStartOnRectangle from '@/icons/16/solid/ArrowRightStartOnRectangle.svelte';
    import SidebarHeader from '@/components/solior/SidebarHeader.svelte';
    import SidebarFooter from '@/components/solior/SidebarFooter.svelte';
    import SidebarBody from '@/components/solior/SidebarBody.svelte';

    let taskLists: TaskList[] = $derived(page.props.taskLists);
    let currentWorkspace: Workspace | null = $derived((page.props.currentWorkspace as Workspace | null) ?? null);
    let workspaces: Workspace[] = $derived((page.props.workspaces as Workspace[] | undefined) ?? []);
    let mcpEnabled: boolean = $derived(Boolean(page.props.mcpEnabled));

    let theme: Theme = $state(getTheme());

    const uniqueId = $props.id();

    function setTheme(value: Theme) {
        theme = value;
        applyTheme(value);
    }

    function handleSwitchWorkspace(workspaceId: number) {
        if (!currentWorkspace || workspaceId === currentWorkspace.id) {
            return;
        }

        router.flushAll();
        router.post(route('workspaces.switch', workspaceId));
    }

    function handleLogout() {
        router.flushAll();

        router.post(route('logout'));
    }
</script>

<Sidebar>
    {#if currentWorkspace}
        <SidebarHeader>
            <SidebarSection>
                <SidebarItem popovertarget={`${uniqueId}-workspaces`} class="w-full">
                    <Square2Stack class="shrink-0" />
                    <span class="truncate font-semibold">{currentWorkspace.title}</span>
                    <ChevronUpDown class="ml-auto size-4 shrink-0" />
                </SidebarItem>

                <Dropdown id={`${uniqueId}-workspaces`} position="bottom-start" fullWidth>
                    {#each workspaces as workspace (workspace.id)}
                        <DropdownItem onclick={() => handleSwitchWorkspace(workspace.id)}>
                            <span class="truncate">{workspace.title}</span>
                            {#if workspace.id === currentWorkspace.id}
                                <Check class="ml-auto shrink-0" />
                            {/if}
                        </DropdownItem>
                    {/each}

                    <DropdownDivider />

                    <DropdownItem onclick={() => dispatchCustomEvent('workspaces.create')}>
                        <Plus /> New Workspace
                    </DropdownItem>
                    <DropdownItem onclick={() => dispatchCustomEvent('workspaces.edit', currentWorkspace)}>
                        <PencilSquare /> Edit Workspace
                    </DropdownItem>
                </Dropdown>
            </SidebarSection>
        </SidebarHeader>
    {/if}

    <SidebarBody>
        <SidebarSection>
            <SidebarItem href={route('inbox')} current={route('inbox').includes(page.url)}>
                <Inbox /> Inbox
            </SidebarItem>
            <SidebarItem href={route('today')} current={route('today').includes(page.url)}>
                <Star /> Today
            </SidebarItem>
            <SidebarItem href={route('upcoming')} current={route('upcoming').includes(page.url)}>
                <CalendarDays /> Upcoming
            </SidebarItem>

            <SidebarItem href={route('closedTasks')} current={route('closedTasks').includes(page.url)}>
                <CheckCircle /> Closed Tasks
            </SidebarItem>
            <SidebarItem href={route('archive')} current={route('archive').includes(page.url)}>
                <ArchiveBox /> Archive
            </SidebarItem>
        </SidebarSection>

        {#if taskLists.length}
            <SidebarSection>
                {#each taskLists.filter((taskList) => !taskList.parentTaskListId) as taskList (taskList.id)}
                    <MenuItem {taskList} {taskLists} />
                {/each}
            </SidebarSection>
        {/if}
    </SidebarBody>

    <SidebarFooter>
        <SidebarSection class="flex items-center justify-between gap-x-2">
            <SidebarItem onclick={() => dispatchCustomEvent('taskLists.create')} class="flex-1">
                <Plus /> New List
            </SidebarItem>

            <Button plain popovertarget={`${uniqueId}-settings`} aria-label="Settings">
                <AdjustmentsHorizontal class="size-4.5!" />
            </Button>

            <Dropdown id={`${uniqueId}-settings`} position="top-end">
                <DropdownItem onclick={() => setTheme('light')}>
                    <Sun /> Light {#if theme === 'light'}<Check class="ml-auto" />{/if}
                </DropdownItem>
                <DropdownItem onclick={() => setTheme('dark')}>
                    <Moon /> Dark {#if theme === 'dark'}<Check class="ml-auto" />{/if}
                </DropdownItem>
                <DropdownItem onclick={() => setTheme('system')}>
                    <ComputerDesktop /> System {#if theme === 'system'}<Check class="ml-auto" />{/if}
                </DropdownItem>

                {#if mcpEnabled}
                    <DropdownDivider />

                    <DropdownItem href={route('settings.mcp')}>
                        <ServerStack /> MCP
                    </DropdownItem>
                {/if}

                <DropdownDivider />

                <DropdownItem onclick={handleLogout} color="error"><ArrowRightStartOnRectangle /> Logout</DropdownItem>
            </Dropdown>
        </SidebarSection>
    </SidebarFooter>
</Sidebar>
