<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Luggage, Plane, Ticket } from '@lucide/vue';
import CopyGroupButton from '@/components/CopyGroupButton.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatPKR } from '@/lib/format';
import groups from '@/routes/groups';
import type { GroupCard } from '@/types/portal';

// One group on the "Find groups" board. On wide screens a table row with each flight on its own
// line (date, flight, sector with times, bag, meal), and days, seats and fare once for the group;
// below that, a card.
defineProps<{ group: GroupCard }>();

// The outbound flight in ink, the flights after it in gold.
function legColour(i: number): string {
    return i === 0
        ? 'text-ink dark:text-cream'
        : 'text-gold-dark dark:text-gold-light';
}
</script>

<template>
    <!-- Wide screens: one row of the block's table. -->
    <div
        class="hidden items-center gap-x-3 px-5 py-3 xl:grid xl:grid-cols-[6rem_5.5rem_minmax(11rem,1fr)_4rem_3rem_2.5rem_2.5rem_7rem_6.5rem]"
    >
        <div class="flex flex-col divide-y divide-dashed">
            <p
                v-for="(leg, i) in group.legs"
                :key="i"
                class="flex h-14 items-center text-sm font-semibold whitespace-nowrap"
            >
                {{ formatDate(leg.departs_on) }}
            </p>
        </div>
        <div class="flex flex-col divide-y divide-dashed">
            <div
                v-for="(leg, i) in group.legs"
                :key="i"
                class="flex h-14 flex-col justify-center"
            >
                <p
                    class="flex items-center gap-1.5 text-sm font-bold whitespace-nowrap"
                >
                    <Plane class="size-3.5" :class="legColour(i)" />
                    {{ leg.flight_number }}
                </p>
                <p
                    v-if="i === 0"
                    class="truncate pl-5 text-[11px] text-muted-foreground"
                >
                    {{ group.airline.name }}
                </p>
            </div>
        </div>
        <div class="flex flex-col divide-y divide-dashed">
            <div
                v-for="(leg, i) in group.legs"
                :key="i"
                class="flex h-14 items-center gap-2"
            >
                <div class="text-center">
                    <p class="text-sm font-extrabold">{{ leg.origin }}</p>
                    <p class="text-xs text-muted-foreground tabular-nums">
                        {{ leg.departs_time }}
                    </p>
                </div>
                <div
                    class="flex flex-1 items-center gap-1"
                    :class="legColour(i)"
                >
                    <span class="h-0.5 flex-1 rounded bg-current opacity-70" />
                    <Plane class="size-4 shrink-0 fill-current" />
                    <span class="h-0.5 flex-1 rounded bg-current opacity-70" />
                </div>
                <div class="text-center">
                    <p class="text-sm font-extrabold">{{ leg.destination }}</p>
                    <p class="text-xs text-muted-foreground tabular-nums">
                        {{ leg.arrives_time
                        }}<sup
                            v-if="leg.arrives_on !== leg.departs_on"
                            class="ml-0.5 font-semibold text-gold-dark"
                            :title="`Arrives ${formatDate(leg.arrives_on)}`"
                            >+1</sup
                        >
                    </p>
                </div>
            </div>
        </div>
        <div class="flex flex-col divide-y divide-dashed">
            <p
                v-for="(leg, i) in group.legs"
                :key="i"
                class="flex h-14 items-center gap-1.5 text-sm whitespace-nowrap"
            >
                <Luggage class="size-3.5 shrink-0" :class="legColour(i)" />{{
                    leg.baggage || '—'
                }}
            </p>
        </div>
        <div class="flex flex-col divide-y divide-dashed">
            <p
                v-for="(leg, i) in group.legs"
                :key="i"
                class="flex h-14 items-center"
            >
                <span
                    class="rounded-full px-2 py-0.5 text-xs font-semibold"
                    :class="
                        leg.meal
                            ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                            : 'bg-muted text-muted-foreground'
                    "
                    >{{ leg.meal ? 'Yes' : 'No' }}</span
                >
            </p>
        </div>
        <p class="text-center text-sm">{{ group.duration_days || '—' }}</p>
        <p
            class="text-center text-sm font-bold tabular-nums"
            :class="group.seats_available === 0 ? 'text-destructive' : ''"
        >
            {{ group.seats_available }}
        </p>
        <div class="text-right">
            <p
                class="text-gold-gradient text-lg font-extrabold whitespace-nowrap tabular-nums"
            >
                {{ formatPKR(group.adult_fare) }}
            </p>
            <p
                v-if="group.discount > 0"
                class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
            >
                {{ formatPKR(group.discount) }} off / booking
            </p>
        </div>
        <div class="flex flex-col items-stretch gap-1.5">
            <Button
                v-if="group.seats_available > 0"
                size="sm"
                as-child
                class="w-full"
            >
                <Link :href="groups.show(group.id)"><Ticket /> Book now</Link>
            </Button>
            <Button v-else size="sm" variant="outline" disabled class="w-full"
                >Sold out</Button
            >
            <CopyGroupButton :group="group" class="w-full" />
        </div>
    </div>

    <!-- Phones and tablets: a card. -->
    <div class="flex flex-col gap-3 p-4 xl:hidden">
        <div
            v-for="(leg, i) in group.legs"
            :key="i"
            class="grid grid-cols-[auto_1fr_auto] items-center gap-3"
        >
            <div>
                <p class="text-sm font-extrabold">{{ leg.origin }}</p>
                <p class="text-xs text-muted-foreground tabular-nums">
                    {{ leg.departs_time }}
                </p>
            </div>
            <div class="flex flex-col items-center gap-0.5">
                <p class="text-[11px] font-semibold text-muted-foreground">
                    {{ formatDate(leg.departs_on) }} · {{ leg.flight_number }}
                </p>
                <div
                    class="flex w-full items-center gap-1"
                    :class="legColour(i)"
                >
                    <span class="h-0.5 flex-1 rounded bg-current opacity-70" />
                    <Plane class="size-3.5 shrink-0 fill-current" />
                    <span class="h-0.5 flex-1 rounded bg-current opacity-70" />
                </div>
                <p class="text-[11px] text-muted-foreground">
                    <template v-if="leg.baggage"
                        >{{ leg.baggage }} kg · </template
                    >{{ leg.meal ? 'Meal' : 'No meal' }}
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm font-extrabold">{{ leg.destination }}</p>
                <p class="text-xs text-muted-foreground tabular-nums">
                    {{ leg.arrives_time }}
                </p>
            </div>
        </div>
        <div
            class="flex flex-wrap items-end justify-between gap-3 border-t border-dashed pt-3"
        >
            <div>
                <p
                    class="text-gold-gradient text-xl font-extrabold tabular-nums"
                >
                    {{ formatPKR(group.adult_fare) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    <span
                        class="font-semibold"
                        :class="
                            group.seats_available === 0
                                ? 'text-destructive'
                                : 'text-foreground'
                        "
                        >{{ group.seats_available }} seats left</span
                    >
                    <template v-if="group.duration_days">
                        · {{ group.duration_days }} days</template
                    >
                    <template v-if="group.discount > 0">
                        · {{ formatPKR(group.discount) }} off</template
                    >
                </p>
            </div>
            <div class="flex gap-2">
                <CopyGroupButton :group="group" />
                <Button v-if="group.seats_available > 0" size="sm" as-child>
                    <Link :href="groups.show(group.id)"
                        ><Ticket /> Book now</Link
                    >
                </Button>
                <Button v-else size="sm" variant="outline" disabled
                    >Sold out</Button
                >
            </div>
        </div>
    </div>
</template>
