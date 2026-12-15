<script lang="ts">
    import Popover from '@/components/solior/Popover.svelte';
    import DropdownItem from '@/components/solior/DropdownItem.svelte';
    import DropdownDivider from '@/components/solior/DropdownDivider.svelte';
    import Input from '@/components/solior/Input.svelte';
    import Flag from '@/icons/16/solid/Flag.svelte';
    import Star from '@/icons/16/solid/Star.svelte';
    import XMark from '@/icons/16/solid/XMark.svelte';
    import Check from '@/icons/16/solid/Check.svelte';
    import { addDays, formatChipDate, isTodayOrPast, startOfToday, toIsoDate } from '@/utils/dates';

    let {
        kind,
        value = '',
        onchange,
    }: {
        kind: 'planned' | 'deadline';
        value?: string | null;
        onchange?: (value: string) => void;
    } = $props();

    const uniqueId = $props.id();
    const popoverId = $derived(`${uniqueId}-date-chip`);
    let popover: Popover;

    const normalizedValue = $derived(value ?? '');
    const hasValue = $derived(normalizedValue.length > 0);
    const isPlannedToday = $derived(kind === 'planned' && hasValue && isTodayOrPast(normalizedValue));

    const label = $derived.by(() => {
        if (!hasValue) {
            return kind === 'planned' ? 'Planned' : 'Deadline';
        }

        return formatChipDate(normalizedValue);
    });

    const presets = $derived.by(() => {
        const today = startOfToday();

        return [
            { label: 'Today', offset: 0 },
            { label: 'Tomorrow', offset: 1 },
            { label: 'Next week', offset: 7 },
        ].map(({ label, offset }) => {
            const date = addDays(today, offset);
            return { label, iso: toIsoDate(date), hint: shortDateHint(date) };
        });
    });

    function shortDateHint(date: Date): string {
        return new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }).format(date).replace(',', '');
    }

    function selectDate(iso: string) {
        onchange?.(iso);
        popover?.hide();
    }

    function handleInputChange(event: Event) {
        selectDate((event.currentTarget as HTMLInputElement).value);
    }
</script>

<button
    type="button"
    popovertarget={popoverId}
    aria-label={kind === 'planned' ? `Planned date: ${label}` : `Deadline: ${label}`}
    class={[
        'flex h-7 shrink-0 items-center gap-1.5 rounded-md bg-neutral-100 pr-2.5 pl-2 text-[13px]/4 transition-colors',
        'hover:bg-neutral-200/70 focus-visible:focus-outline focus-visible:outline-neutral-600',
        'dark:bg-white/8 dark:hover:bg-white/12 dark:focus-visible:outline-neutral-400',
        hasValue ? 'font-medium text-neutral-900 dark:text-neutral-50' : 'text-neutral-500 dark:text-neutral-400',
    ]}
>
    {#if isPlannedToday}
        <Star class="size-3.5 shrink-0 text-amber-500 dark:text-amber-400" />
    {:else if kind === 'planned'}
        <svg
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            stroke-width="1.4"
            aria-hidden="true"
            class={['size-3.5 shrink-0', hasValue ? 'text-neutral-600 dark:text-neutral-300' : 'text-neutral-500 dark:text-neutral-400']}
        >
            <rect x="2.25" y="3.25" width="11.5" height="10.5" rx="2" />
            <path d="M2.5 6.75H13.5M5.5 1.75V4.25M10.5 1.75V4.25" stroke-linecap="round" />
        </svg>
    {:else}
        <Flag class={['size-3.25 shrink-0', hasValue ? 'text-neutral-600 dark:text-neutral-300' : 'text-neutral-500 dark:text-neutral-400']} />
    {/if}

    <span>{label}</span>
</button>

<Popover
    bind:this={popover}
    id={popoverId}
    position="bottom-start"
    closeOnClick={false}
    gap={2}
    class="w-56 rounded-xl bg-white p-1 shadow-xs inset-ring inset-ring-neutral-200 dark:bg-neutral-800 dark:shadow-none dark:inset-ring-neutral-700"
>
    <div class="grid">
        {#each presets as preset (preset.iso)}
            <DropdownItem onclick={() => selectDate(preset.iso)}>
                <span>{preset.label}</span>
                <span
                    class="ml-auto flex items-center gap-1.5 text-xs font-normal text-neutral-500 group-hover:text-white/75 dark:text-neutral-400 dark:group-hover:text-neutral-900/70"
                >
                    {preset.hint}
                    {#if normalizedValue === preset.iso}
                        <Check class="size-3.5 text-current" />
                    {/if}
                </span>
            </DropdownItem>
        {/each}

        <DropdownDivider />

        <div class="p-1.5">
            <Input
                type="date"
                value={normalizedValue}
                onchange={handleInputChange}
                aria-label={kind === 'planned' ? 'Pick planned date' : 'Pick deadline'}
            />
        </div>

        {#if hasValue}
            <DropdownDivider />

            <DropdownItem onclick={() => selectDate('')} color="danger">
                <XMark />
                Clear date
            </DropdownItem>
        {/if}
    </div>
</Popover>
