<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Ban,
    Building,
    Clock,
    Handshake,
    Pencil,
    Plus,
    Search,
    Send,
    SlidersHorizontal,
    Ticket,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import AirlineMark from '@/components/AirlineMark.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import CopyGroupButton from '@/components/CopyGroupButton.vue';
import Pagination from '@/components/Pagination.vue';
import PaymentWindowDialog from '@/components/PaymentWindowDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatPKR, formatWeekday } from '@/lib/format';
import admin from '@/routes/admin';
import type { Leg, Paginated } from '@/types/portal';

type GroupRow = {
    id: number;
    sector: string;
    departure_date: string;
    return_date: string | null;
    duration_days: number | null;
    airline: { name: string; code: string; logo: string | null };
    group_type: string;
    total_seats: number;
    seats_confirmed: number;
    seats_held: number;
    seats_available: number;
    adult_fare: number;
    discount: number;
    hold_minutes: number;
    legs: Leg[];
    sourcing: 'direct' | 'outsourced';
    supplier: string | null;
    status: 'draft' | 'published' | 'closed';
};

type Status = 'all' | 'published' | 'draft' | 'closed';

const props = defineProps<{
    groups: Paginated<GroupRow>;
    filters: {
        status: Status;
        type: number | null;
        airlines: number[];
        sectors: string[];
        sourcing: 'direct' | 'outsourced' | null;
        suppliers: number[];
        search: string | null;
        past: boolean;
    };
    statusCounts: Record<Status, number>;
    categoryCounts: {
        all: number;
        categories: { id: number; name: string; count: number }[];
    };
    options: {
        airlines: {
            id: number;
            name: string;
            code: string;
            logo: string | null;
            count: number;
        }[];
        sectors: { sector: string; count: number }[];
        sourcing: { all: number; direct: number; outsourced: number };
        suppliers: { id: number; name: string; count: number }[];
    };
    defaultHoldMinutes: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Groups', href: admin.groups.index() }],
    },
});

const statusTabs: { value: Status; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'published', label: 'Published' },
    { value: 'draft', label: 'Draft' },
    { value: 'closed', label: 'Closed' },
];

const filters = reactive({
    status: props.filters.status,
    type: props.filters.type,
    airlines: [...props.filters.airlines],
    sectors: [...props.filters.sectors],
    sourcing: props.filters.sourcing ?? '',
    suppliers: [...props.filters.suppliers],
    search: props.filters.search ?? '',
    past: props.filters.past,
});

// Suppliers only narrow outsourced groups, so choosing "Direct" lets them go.
watch(
    () => filters.sourcing,
    (sourcing) => {
        if (sourcing === 'direct') {
            filters.suppliers = [];
        }
    },
);

let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    filters,
    () => {
        clearTimeout(timer);
        // Wait for typing to pause before reloading the list.
        timer = setTimeout(() => {
            router.get(
                admin.groups.index.url(),
                {
                    status: filters.status,
                    type: filters.type ?? undefined,
                    airlines: filters.airlines.length
                        ? filters.airlines
                        : undefined,
                    sectors: filters.sectors.length
                        ? filters.sectors
                        : undefined,
                    sourcing: filters.sourcing || undefined,
                    suppliers: filters.suppliers.length
                        ? filters.suppliers
                        : undefined,
                    search: filters.search.trim() || undefined,
                    past: filters.past ? 1 : undefined,
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);
    },
    { deep: true },
);

function toggle<T>(list: T[], value: T) {
    const i = list.indexOf(value);
    if (i === -1) {
        list.push(value);
    } else {
        list.splice(i, 1);
    }
}

const sideFilters = computed(
    () =>
        filters.airlines.length +
        filters.sectors.length +
        filters.suppliers.length +
        (filters.sourcing ? 1 : 0),
);
const anyFilter = computed(
    () => sideFilters.value > 0 || !!filters.search || filters.past,
);

function clear() {
    Object.assign(filters, {
        airlines: [],
        sectors: [],
        sourcing: '',
        suppliers: [],
        search: '',
        past: false,
    });
}

// On narrower screens the sidebar folds away behind a button.
const showFilters = ref(false);

function setStatus(group: GroupRow, status: GroupRow['status']) {
    router.patch(
        admin.groups.status.url(group.id),
        { status },
        { preserveScroll: true, onSuccess: () => (closing.value = null) },
    );
}

// The payment window opens in a small dialog instead of the whole group form.
const windowFor = ref<GroupRow | null>(null);
const windowOpen = computed({
    get: () => windowFor.value !== null,
    set: (value) => {
        if (!value) {
            windowFor.value = null;
        }
    },
});

// Deleting hides the group everywhere (a soft delete on the server), so it asks first.
const deleting = ref<GroupRow | null>(null);
const deleteError = ref<string | undefined>();
const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (value) => {
        if (!value) {
            deleting.value = null;
            deleteError.value = undefined;
        }
    },
});
const deleteProcessing = ref(false);

function deleteGroup() {
    if (!deleting.value) {
        return;
    }
    router.delete(admin.groups.destroy.url(deleting.value.id), {
        preserveScroll: true,
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => (deleteProcessing.value = false),
        onSuccess: () => (deleteOpen.value = false),
        onError: (errors) => (deleteError.value = errors.group),
    });
}

// Closing stops sales, so it asks first; publishing is one click.
const closing = ref<GroupRow | null>(null);
const closeOpen = computed({
    get: () => closing.value !== null,
    set: (value) => {
        if (!value) {
            closing.value = null;
        }
    },
});

// The status column only earns its place on the "All" tab.
const showStatus = computed(() => filters.status === 'all');
</script>

<template>
    <Head title="Groups" />

    <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1
                    class="font-display text-2xl font-semibold sm:text-[1.7rem]"
                >
                    Groups
                </h1>
                <p class="text-sm text-muted-foreground">
                    Seat blocks AMS has bought, with what is sold and left.
                </p>
            </div>
            <Button as-child>
                <Link :href="admin.groups.create()"><Plus /> New group</Link>
            </Button>
        </div>

        <!-- Status tabs: Published by default. -->
        <div
            class="flex w-fit max-w-full gap-1 overflow-x-auto rounded-full border bg-card p-1"
        >
            <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                class="flex shrink-0 items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    filters.status === tab.value
                        ? 'tab-active'
                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                "
                @click="filters.status = tab.value"
            >
                {{ tab.label }}
                <span
                    class="rounded-full px-1.5 text-xs tabular-nums"
                    :class="
                        filters.status === tab.value
                            ? 'bg-white/15'
                            : 'bg-muted'
                    "
                    >{{ statusCounts[tab.value] }}</span
                >
            </button>
        </div>

        <!-- Category tabs. -->
        <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            <button
                type="button"
                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    filters.type === null
                        ? 'border-gold bg-gold/15 text-foreground'
                        : 'bg-card hover:border-gold/50'
                "
                @click="filters.type = null"
            >
                All categories ({{ categoryCounts.all }})
            </button>
            <button
                v-for="category in categoryCounts.categories"
                :key="category.id"
                type="button"
                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    filters.type === category.id
                        ? 'border-gold bg-gold/15 text-foreground'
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
                class="min-[1700px]:hidden"
                @click="showFilters = !showFilters"
                ><SlidersHorizontal /> Filters
                <span
                    v-if="sideFilters"
                    class="rounded-full bg-gold px-1.5 text-[11px] font-bold text-night"
                    >{{ sideFilters }}</span
                ></Button
            >
            <div class="relative w-full sm:w-72">
                <Search
                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                />
                <Input
                    v-model="filters.search"
                    placeholder="Route, flight, airline or PNR"
                    class="pl-8"
                />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input
                    v-model="filters.past"
                    type="checkbox"
                    class="size-4 rounded border-input accent-gold-dark"
                />
                Show departed
            </label>
            <Button v-if="anyFilter" variant="ghost" size="sm" @click="clear"
                ><X /> Clear filters</Button
            >
        </div>

        <div class="grid items-start gap-5 min-[1700px]:grid-cols-[15rem_1fr]">
            <!-- Sidebar: airlines, sectors, source and suppliers, each with counts. -->
            <aside
                class="panel flex-col gap-5 p-4 min-[1700px]:sticky min-[1700px]:top-20 min-[1700px]:flex min-[1700px]:flex-col min-[1700px]:flex-nowrap sm:flex-row sm:flex-wrap"
                :class="showFilters ? 'flex' : 'hidden'"
            >
                <section class="min-w-48 flex-1">
                    <h2 class="mb-2 text-sm font-bold">Airlines</h2>
                    <div
                        class="flex max-h-64 flex-col gap-1 overflow-y-auto pr-1"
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
                            None.
                        </p>
                    </div>
                </section>

                <section
                    class="min-w-48 flex-1 min-[1700px]:border-t min-[1700px]:pt-4"
                >
                    <h2 class="mb-2 text-sm font-bold">Sectors</h2>
                    <div
                        class="flex max-h-64 flex-col gap-1 overflow-y-auto pr-1"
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
                            None.
                        </p>
                    </div>
                </section>

                <section
                    class="min-w-48 flex-1 min-[1700px]:border-t min-[1700px]:pt-4"
                >
                    <h2 class="mb-2 text-sm font-bold">Source</h2>
                    <div class="flex flex-col gap-1">
                        <label
                            v-for="choice in [
                                {
                                    value: '',
                                    label: 'Direct & outsourced',
                                    count: options.sourcing.all,
                                },
                                {
                                    value: 'direct',
                                    label: 'Direct (AMS)',
                                    count: options.sourcing.direct,
                                },
                                {
                                    value: 'outsourced',
                                    label: 'Outsourced',
                                    count: options.sourcing.outsourced,
                                },
                            ]"
                            :key="choice.value"
                            class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-muted"
                        >
                            <input
                                v-model="filters.sourcing"
                                type="radio"
                                name="sourcing"
                                :value="choice.value"
                                class="size-4 shrink-0 accent-gold-dark"
                            />
                            <span class="flex-1">{{ choice.label }}</span>
                            <span
                                class="text-xs text-muted-foreground tabular-nums"
                                >{{ choice.count }}</span
                            >
                        </label>
                    </div>

                    <template
                        v-if="
                            filters.sourcing !== 'direct' &&
                            options.suppliers.length
                        "
                    >
                        <h3
                            class="mt-3 mb-1 px-2 text-xs font-semibold text-muted-foreground"
                        >
                            Suppliers
                        </h3>
                        <div
                            class="flex max-h-48 flex-col gap-1 overflow-y-auto pr-1"
                        >
                            <label
                                v-for="supplier in options.suppliers"
                                :key="supplier.id"
                                class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-muted"
                            >
                                <input
                                    type="checkbox"
                                    class="size-4 shrink-0 rounded border-input accent-gold-dark"
                                    :checked="
                                        filters.suppliers.includes(supplier.id)
                                    "
                                    @change="
                                        toggle(filters.suppliers, supplier.id)
                                    "
                                />
                                <span class="min-w-0 flex-1 truncate">{{
                                    supplier.name
                                }}</span>
                                <span
                                    class="text-xs text-muted-foreground tabular-nums"
                                    >{{ supplier.count }}</span
                                >
                            </label>
                        </div>
                    </template>
                </section>
            </aside>

            <div class="flex min-w-0 flex-col gap-4">
                <div class="panel overflow-x-auto">
                    <table class="data-table data-table-brand">
                        <thead>
                            <tr>
                                <th class="px-3 py-3 font-medium">Departure</th>
                                <th class="px-3 py-3 font-medium">Route</th>
                                <th class="px-3 py-3 font-medium">Seats</th>
                                <th class="px-3 py-3 text-right font-medium">
                                    Adult fare
                                </th>
                                <th class="px-3 py-3 font-medium">
                                    Pay within
                                </th>
                                <th
                                    v-if="showStatus"
                                    class="px-3 py-3 font-medium"
                                >
                                    Status
                                </th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="group in groups.data" :key="group.id">
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="font-medium">
                                        {{ formatDate(group.departure_date) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{
                                            formatWeekday(group.departure_date)
                                        }}
                                        <template v-if="group.duration_days">
                                            ·
                                            {{ group.duration_days }}
                                            days</template
                                        >
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <AirlineMark
                                            :code="group.airline.code"
                                            :name="group.airline.name"
                                            :logo="group.airline.logo"
                                            size="sm"
                                        />
                                        <div class="min-w-0 whitespace-nowrap">
                                            <div class="font-medium">
                                                {{ group.sector }}
                                            </div>
                                            <div
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ group.airline.name }} ·
                                                {{ group.group_type }}
                                            </div>
                                            <span
                                                class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                :class="
                                                    group.sourcing === 'direct'
                                                        ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                        : 'bg-sky-50 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'
                                                "
                                            >
                                                <component
                                                    :is="
                                                        group.sourcing ===
                                                        'direct'
                                                            ? Building
                                                            : Handshake
                                                    "
                                                    class="size-3"
                                                />
                                                {{
                                                    group.sourcing === 'direct'
                                                        ? 'Direct'
                                                        : (group.supplier ??
                                                          'Outsourced')
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="font-medium tabular-nums">
                                        {{ group.seats_available }} left of
                                        {{ group.total_seats }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ group.seats_confirmed }} confirmed ·
                                        {{ group.seats_held }} on hold
                                    </div>
                                </td>
                                <td
                                    class="px-3 py-3 text-right whitespace-nowrap tabular-nums"
                                >
                                    {{ formatPKR(group.adult_fare) }}
                                    <div
                                        v-if="group.discount > 0"
                                        class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                                    >
                                        −{{ formatPKR(group.discount) }} /
                                        booking
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="group/window inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold tabular-nums transition hover:border-gold hover:bg-gold/10"
                                        :title="`Change how long agencies have to pay for ${group.sector}`"
                                        @click="windowFor = group"
                                    >
                                        <Clock
                                            class="size-3.5 text-gold-dark"
                                        />
                                        {{ group.hold_minutes }} min
                                        <Pencil
                                            class="size-3 text-muted-foreground opacity-60 group-hover/window:opacity-100"
                                        />
                                    </button>
                                </td>
                                <td v-if="showStatus" class="px-3 py-3">
                                    <StatusBadge :status="group.status" />
                                </td>
                                <td class="px-3 py-3">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            v-if="group.status !== 'published'"
                                            size="sm"
                                            @click="
                                                setStatus(group, 'published')
                                            "
                                            ><Send /> Publish</Button
                                        >
                                        <Button
                                            v-else
                                            size="sm"
                                            variant="outline"
                                            class="text-destructive hover:text-destructive"
                                            @click="closing = group"
                                            ><Ban /> Close</Button
                                        >
                                        <Button
                                            size="icon-sm"
                                            variant="outline"
                                            as-child
                                        >
                                            <Link
                                                :href="
                                                    admin.bookings.index({
                                                        query: {
                                                            group: group.id,
                                                        },
                                                    })
                                                "
                                                :aria-label="`Bookings on ${group.sector}`"
                                                title="Bookings"
                                                ><Ticket
                                            /></Link>
                                        </Button>
                                        <CopyGroupButton
                                            :group="group"
                                            icon-only
                                        />
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            as-child
                                        >
                                            <Link
                                                :href="
                                                    admin.groups.edit(group.id)
                                                "
                                                aria-label="Edit group"
                                                title="Edit"
                                                ><Pencil
                                            /></Link>
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            :aria-label="`Delete group ${group.sector}`"
                                            :title="`Delete ${group.sector}`"
                                            @click="deleting = group"
                                            ><Trash2
                                        /></Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="groups.data.length === 0">
                                <td
                                    :colspan="showStatus ? 7 : 6"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    No groups match these filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    :links="groups.links"
                    :from="groups.from"
                    :to="groups.to"
                    :total="groups.total"
                />
            </div>
        </div>

        <PaymentWindowDialog
            v-model:open="windowOpen"
            :group="windowFor"
            :default-minutes="defaultHoldMinutes"
        />

        <ConfirmDialog
            v-model:open="deleteOpen"
            :title="`Delete ${deleting?.sector ?? ''} group?`"
            :description="
                deleting
                    ? `${formatDate(deleting.departure_date)} · ${deleting.airline.name}. It disappears from the portal for agencies and from this list. Bookings already made on it keep their details.`
                    : ''
            "
            confirm-label="Delete group"
            destructive
            :processing="deleteProcessing"
            :error="deleteError"
            @confirm="deleteGroup"
        />

        <ConfirmDialog
            v-model:open="closeOpen"
            :title="`Close ${closing?.sector ?? ''} sales?`"
            description="Agencies can no longer book this group. Existing bookings stay as they are; you can publish it again later."
            confirm-label="Close sales"
            destructive
            @confirm="closing && setStatus(closing, 'closed')"
        />
    </div>
</template>
