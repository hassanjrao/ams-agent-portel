<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Check,
    Copy,
    FileDown,
    PlaneTakeoff,
    Search,
    SlidersHorizontal,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AirlineMark from '@/components/AirlineMark.vue';
import EmptyState from '@/components/EmptyState.vue';
import GroupTicketRow from '@/components/GroupTicketRow.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { copyText, groupText } from '@/lib/groupText';
import groupsRoutes from '@/routes/groups';
import type { GroupCard } from '@/types/portal';

type Block = {
    key: string;
    airline: { name: string; code: string; logo: string | null };
    sector: string;
    groups: GroupCard[];
};

const props = defineProps<{
    blocks: Block[];
    total: number;
    filters: {
        type: number | null;
        airlines: number[];
        sectors: string[];
        date: string | null;
        search: string | null;
    };
    categories: { id: number; name: string; count: number }[];
    options: {
        airlines: {
            id: number;
            name: string;
            code: string;
            logo: string | null;
            count: number;
        }[];
        sectors: { sector: string; count: number }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Find groups', href: groupsRoutes.index() }],
    },
});

const filters = reactive({
    type: props.filters.type,
    airlines: [...props.filters.airlines],
    sectors: [...props.filters.sectors],
    date: props.filters.date ?? '',
    search: props.filters.search ?? '',
});

const allCount = computed(() =>
    props.categories.reduce((sum, c) => sum + c.count, 0),
);
const filtered = computed(
    () =>
        !!(
            filters.airlines.length ||
            filters.sectors.length ||
            filters.date ||
            filters.search
        ),
);

function query() {
    return {
        type: filters.type ?? undefined,
        airlines: filters.airlines.length ? filters.airlines : undefined,
        sectors: filters.sectors.length ? filters.sectors : undefined,
        date: filters.date || undefined,
        search: filters.search.trim() || undefined,
    };
}

let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    filters,
    () => {
        clearTimeout(timer);
        // Wait for typing to pause before reloading the list.
        timer = setTimeout(() => {
            router.get(groupsRoutes.index.url(), query(), {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, 300);
    },
    { deep: true },
);

function clear() {
    Object.assign(filters, { airlines: [], sectors: [], date: '', search: '' });
}

function toggle<T>(list: T[], value: T) {
    const i = list.indexOf(value);
    if (i === -1) {
        list.push(value);
    } else {
        list.splice(i, 1);
    }
}

// The PDF of exactly what's on screen.
const pdfUrl = computed(() => groupsRoutes.pdf.url({ query: query() }));

// Copy one block, or everything listed, as text to paste into WhatsApp.
const copiedKey = ref<string | null>(null);
async function copyGroups(list: GroupCard[], key: string) {
    if (await copyText(list.map((g) => groupText(g)).join('\n\n'))) {
        copiedKey.value = key;
        setTimeout(() => (copiedKey.value = null), 1800);
        toast.success(
            `${list.length} ${list.length === 1 ? 'group' : 'groups'} copied`,
        );
    } else {
        toast.error("Couldn't copy. Select the details and copy them by hand.");
    }
}
const allGroups = computed(() => props.blocks.flatMap((b) => b.groups));

// On phones the sidebar folds away behind a button.
const showFilters = ref(false);
const activeFilters = computed(
    () => filters.airlines.length + filters.sectors.length,
);
</script>

<template>
    <Head title="Find groups" />

    <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
        <PageHeader
            eyebrow="Seats on sale"
            title="Group tickets"
            :description="`${total} ${total === 1 ? 'group' : 'groups'} listed, by airline and route, soonest departures first.`"
        >
            <Button variant="outline" as-child>
                <a :href="pdfUrl" download><FileDown /> Download PDF</a>
            </Button>
            <Button
                :disabled="allGroups.length === 0"
                @click="copyGroups(allGroups, 'all')"
            >
                <component :is="copiedKey === 'all' ? Check : Copy" />
                Copy all ({{ allGroups.length }})
            </Button>
        </PageHeader>

        <!-- Category tabs, each with how many groups it has on sale. -->
        <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            <button
                type="button"
                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    filters.type === null
                        ? 'border-ink bg-ink text-cream dark:border-gold dark:bg-gold dark:text-night'
                        : 'bg-card hover:border-gold/50'
                "
                @click="filters.type = null"
            >
                All groups ({{ allCount }})
            </button>
            <button
                v-for="category in categories"
                :key="category.id"
                type="button"
                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    filters.type === category.id
                        ? 'border-ink bg-ink text-cream dark:border-gold dark:bg-gold dark:text-night'
                        : 'bg-card hover:border-gold/50'
                "
                @click="filters.type = category.id"
            >
                {{ category.name }} ({{ category.count }})
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                class="2xl:hidden"
                @click="showFilters = !showFilters"
                ><SlidersHorizontal /> Airlines &amp; sectors
                <span
                    v-if="activeFilters"
                    class="rounded-full bg-gold px-1.5 text-[11px] font-bold text-night"
                    >{{ activeFilters }}</span
                ></Button
            >
            <label class="flex items-center gap-2 text-sm">
                <span class="text-muted-foreground">Departure</span>
                <Input v-model="filters.date" type="date" class="w-44" />
            </label>
            <div class="relative w-full sm:w-72">
                <Search
                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                />
                <Input
                    v-model="filters.search"
                    placeholder="Search: JED, SV801, Saudia"
                    class="pl-8"
                />
            </div>
            <Button v-if="filtered" variant="ghost" size="sm" @click="clear"
                ><X /> Clear filters</Button
            >
        </div>

        <div class="grid items-start gap-5 2xl:grid-cols-[15.5rem_1fr]">
            <!-- Airlines and sectors: what's on sale in the chosen category. -->
            <aside
                class="panel flex-col gap-5 p-4 sm:flex-row 2xl:sticky 2xl:top-20 2xl:flex 2xl:flex-col"
                :class="showFilters ? 'flex' : 'hidden'"
            >
                <section class="min-w-0 flex-1">
                    <h2 class="mb-2 text-sm font-bold">Airlines</h2>
                    <div
                        class="flex max-h-72 flex-col gap-1 overflow-y-auto pr-1"
                    >
                        <label
                            v-for="airline in options.airlines"
                            :key="airline.id"
                            class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-muted"
                        >
                            <input
                                type="checkbox"
                                class="size-4 shrink-0 rounded border-input accent-gold-dark"
                                :checked="filters.airlines.includes(airline.id)"
                                @change="toggle(filters.airlines, airline.id)"
                            />
                            <AirlineMark
                                :code="airline.code"
                                :name="airline.name"
                                :logo="airline.logo"
                                size="sm"
                            />
                            <span class="min-w-0 flex-1 truncate">{{
                                airline.name
                            }}</span>
                            <span
                                class="text-xs text-muted-foreground tabular-nums"
                                >{{ airline.count }}</span
                            >
                        </label>
                        <p
                            v-if="options.airlines.length === 0"
                            class="px-2 text-xs text-muted-foreground"
                        >
                            None on sale.
                        </p>
                    </div>
                </section>
                <section
                    class="min-w-0 flex-1 border-t pt-4 sm:border-t-0 sm:pt-0 2xl:border-t 2xl:pt-4"
                >
                    <h2 class="mb-2 text-sm font-bold">Sectors</h2>
                    <div
                        class="flex max-h-72 flex-col gap-1 overflow-y-auto pr-1"
                    >
                        <label
                            v-for="option in options.sectors"
                            :key="option.sector"
                            class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-muted"
                        >
                            <input
                                type="checkbox"
                                class="size-4 shrink-0 rounded border-input accent-gold-dark"
                                :checked="
                                    filters.sectors.includes(option.sector)
                                "
                                @change="toggle(filters.sectors, option.sector)"
                            />
                            <span
                                class="min-w-0 flex-1 truncate font-semibold"
                                >{{ option.sector }}</span
                            >
                            <span
                                class="text-xs text-muted-foreground tabular-nums"
                                >{{ option.count }}</span
                            >
                        </label>
                        <p
                            v-if="options.sectors.length === 0"
                            class="px-2 text-xs text-muted-foreground"
                        >
                            None on sale.
                        </p>
                    </div>
                </section>
            </aside>

            <div class="flex min-w-0 flex-col gap-5">
                <!-- One block per airline and route. -->
                <section
                    v-for="block in blocks"
                    :key="block.key"
                    class="panel overflow-hidden"
                >
                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-3 border-b bg-gradient-to-r from-sand/70 to-card px-4 py-3 sm:px-5 dark:from-secondary"
                    >
                        <div
                            v-if="block.airline.logo"
                            class="flex h-11 w-28 shrink-0 items-center justify-center rounded-xl bg-white px-2 ring-1 ring-black/5 sm:h-14 sm:w-36"
                        >
                            <img
                                :src="block.airline.logo"
                                :alt="block.airline.name"
                                class="max-h-full max-w-full object-contain"
                            />
                        </div>
                        <AirlineMark
                            v-else
                            :code="block.airline.code"
                            :name="block.airline.name"
                        />
                        <div class="min-w-0 flex-1">
                            <p
                                class="flex items-center gap-2 text-base font-extrabold tracking-wide whitespace-nowrap sm:text-lg sm:tracking-[0.12em]"
                            >
                                <PlaneTakeoff
                                    class="size-5 shrink-0 text-gold-dark"
                                />
                                {{ block.sector }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ block.airline.name }} ·
                                {{ block.groups.length }}
                                {{
                                    block.groups.length === 1
                                        ? 'group'
                                        : 'groups'
                                }}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            class="w-full sm:w-auto"
                            @click="copyGroups(block.groups, block.key)"
                        >
                            <component
                                :is="copiedKey === block.key ? Check : Copy"
                            />
                            Copy sector
                        </Button>
                    </div>
                    <div
                        class="hidden gap-x-3 bg-ink px-[31px] py-2.5 text-[11px] font-semibold tracking-wide text-cream uppercase xl:grid xl:grid-cols-[6rem_5.5rem_minmax(11rem,1fr)_4rem_3rem_2.5rem_2.5rem_7rem_6.5rem] dark:bg-secondary"
                    >
                        <span>Date</span>
                        <span>Flight</span>
                        <span class="text-center">Sector</span>
                        <span>Bag</span>
                        <span>Meal</span>
                        <span class="text-center">Days</span>
                        <span class="text-center">Seats</span>
                        <span class="text-right">Fare</span>
                        <span></span>
                    </div>
                    <!-- Each group its own card, so two groups never read as one.
                         The header above is padded to line up with the cards' columns
                         (10px strip padding + 1px card border + 20px row padding). -->
                    <div class="flex flex-col gap-2.5 bg-muted/60 p-2.5">
                        <div
                            v-for="group in block.groups"
                            :key="group.id"
                            class="overflow-hidden rounded-xl border bg-card shadow-xs transition hover:border-gold/50 hover:shadow-md"
                        >
                            <GroupTicketRow :group="group" />
                        </div>
                    </div>
                </section>

                <div v-if="blocks.length === 0" class="panel">
                    <EmptyState
                        :icon="PlaneTakeoff"
                        :title="
                            filtered || filters.type
                                ? 'No groups match these filters'
                                : 'No groups on sale right now'
                        "
                        :description="
                            filtered || filters.type
                                ? 'Try another date, airline or sector, or clear the filters.'
                                : 'New seat blocks appear here as soon as AMS publishes them.'
                        "
                    >
                        <Button v-if="filtered" variant="outline" @click="clear"
                            >Clear filters</Button
                        >
                    </EmptyState>
                </div>
            </div>
        </div>
    </div>
</template>
