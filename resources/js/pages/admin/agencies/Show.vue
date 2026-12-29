<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Ban, CheckCircle2, Landmark, Pencil } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { balanceLabel, formatDate, formatPKR } from '@/lib/format';
import admin from '@/routes/admin';

type Agency = {
    id: number;
    name: string;
    contact_person: string;
    phone: string;
    email: string;
    city: string;
    country: string;
    address: string | null;
    admin_notes: string | null;
    status: 'pending' | 'active' | 'suspended';
    approved_at: string | null;
    created_at: string;
    balance: number;
    users: { id: number; name: string; email: string; phone: string | null }[];
};

type BookingRow = {
    id: number;
    reference: string;
    sector: string;
    departure_date: string;
    passengers: number;
    total_amount: number;
    status: string;
};

const props = defineProps<{ agency: Agency; recentBookings: BookingRow[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Agencies', href: admin.agencies.index() }],
    },
});

const form = useForm({
    status: '',
    admin_notes: props.agency.admin_notes ?? '',
});

// Correcting the agency's details: name, contact, phone, email and address.
const editing = ref(false);
const details = useForm({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    city: '',
    country: '',
    address: '',
});

function openEdit() {
    details.defaults({
        name: props.agency.name,
        contact_person: props.agency.contact_person,
        phone: props.agency.phone,
        email: props.agency.email,
        city: props.agency.city,
        country: props.agency.country,
        address: props.agency.address ?? '',
    });
    details.reset();
    details.clearErrors();
    editing.value = true;
}

function saveDetails() {
    details.submit(admin.agencies.update(props.agency.id), {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });
}

function setStatus(status: 'active' | 'suspended') {
    form.status = status;
    form.submit(admin.agencies.status(props.agency.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="agency.name" />

    <div class="flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-3">
                    <h1
                        class="font-display text-2xl font-semibold sm:text-[1.7rem]"
                    >
                        {{ agency.name }}
                    </h1>
                    <StatusBadge :status="agency.status" />
                </div>
                <p class="text-sm text-muted-foreground">
                    Signed up {{ formatDate(agency.created_at) }}
                    <template v-if="agency.approved_at">
                        · approved
                        {{ formatDate(agency.approved_at) }}</template
                    >
                </p>
            </div>
            <div class="flex gap-2">
                <Button
                    v-if="agency.status !== 'active'"
                    :disabled="form.processing"
                    @click="setStatus('active')"
                    ><CheckCircle2 />
                    {{ agency.status === 'pending' ? 'Approve' : 'Reactivate' }}
                </Button>
                <Button
                    v-if="agency.status !== 'suspended'"
                    variant="outline"
                    :disabled="form.processing"
                    @click="setStatus('suspended')"
                    ><Ban /> Suspend</Button
                >
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="panel p-5 md:col-span-2">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="font-medium">Details</h2>
                    <Button variant="outline" size="sm" @click="openEdit"
                        ><Pencil /> Edit details</Button
                    >
                </div>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Contact person</dt>
                        <dd>{{ agency.contact_person }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Phone</dt>
                        <dd>
                            <a
                                :href="`tel:${agency.phone}`"
                                class="hover:underline"
                                >{{ agency.phone }}</a
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Email</dt>
                        <dd>{{ agency.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">City</dt>
                        <dd>{{ agency.city }}, {{ agency.country }}</dd>
                    </div>
                    <div v-if="agency.address" class="sm:col-span-2">
                        <dt class="text-muted-foreground">Address</dt>
                        <dd>{{ agency.address }}</dd>
                    </div>
                </dl>
            </div>
            <div
                class="panel flex flex-col border-gold/40 bg-gradient-to-br from-card to-sand/60 p-5 dark:to-secondary"
            >
                <h2 class="text-sm text-muted-foreground">
                    {{ balanceLabel(agency.balance) }}
                </h2>
                <p class="mt-2 text-2xl font-extrabold tabular-nums">
                    {{ formatPKR(Math.abs(agency.balance)) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Confirmed bookings minus approved payments and refunds.
                </p>
                <Button as-child variant="outline" size="sm" class="mt-4 w-fit">
                    <Link :href="admin.agencies.ledger(agency.id)"
                        ><Landmark /> Statement &amp; adjustments</Link
                    >
                </Button>
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="admin_notes"
                >Internal notes (saved with Approve / Suspend)</Label
            >
            <textarea
                id="admin_notes"
                v-model="form.admin_notes"
                rows="2"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
            ></textarea>
            <InputError :message="form.errors.admin_notes" />
        </div>

        <div class="panel overflow-hidden">
            <h2 class="border-b px-4 py-3 font-medium">Staff logins</h2>
            <ul class="divide-y text-sm">
                <li
                    v-for="user in agency.users"
                    :key="user.id"
                    class="flex flex-wrap justify-between gap-2 px-4 py-3"
                >
                    <span class="font-medium">{{ user.name }}</span>
                    <span class="text-muted-foreground"
                        >{{ user.email }}
                        <template v-if="user.phone">
                            · {{ user.phone }}</template
                        ></span
                    >
                </li>
            </ul>
        </div>

        <div class="panel overflow-x-auto">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 class="font-semibold">Recent bookings</h2>
                <Link
                    :href="
                        admin.bookings.index({ query: { search: agency.name } })
                    "
                    class="text-sm font-semibold text-highlight hover:underline"
                    >All bookings</Link
                >
            </div>
            <table class="data-table">
                <tbody class="divide-y">
                    <tr v-for="booking in recentBookings" :key="booking.id">
                        <td class="px-4 py-3 font-mono text-xs">
                            <Link
                                :href="admin.bookings.show(booking.id)"
                                class="font-bold hover:text-highlight"
                                >{{ booking.reference }}</Link
                            >
                        </td>
                        <td class="px-4 py-3">
                            {{ booking.sector }} ·
                            {{ formatDate(booking.departure_date) }}
                        </td>
                        <td class="px-4 py-3 tabular-nums">
                            {{ booking.passengers }} pax
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ formatPKR(booking.total_amount) }}
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge :status="booking.status" />
                        </td>
                    </tr>
                    <tr v-if="recentBookings.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No bookings yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Dialog v-model:open="editing">
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="saveDetails">
                <DialogHeader>
                    <DialogTitle>Edit agency details</DialogTitle>
                    <DialogDescription
                        >Shown to AMS staff and on this agency's booking PDFs.
                        Staff logins keep their own name and
                        email.</DialogDescription
                    >
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="agency-name">Agency name</Label>
                    <Input id="agency-name" v-model="details.name" required />
                    <InputError :message="details.errors.name" />
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="agency-contact">Contact person</Label>
                        <Input
                            id="agency-contact"
                            v-model="details.contact_person"
                            required
                        />
                        <InputError :message="details.errors.contact_person" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="agency-phone">Phone</Label>
                        <Input
                            id="agency-phone"
                            v-model="details.phone"
                            type="tel"
                            placeholder="0300 1234567"
                            required
                        />
                        <InputError :message="details.errors.phone" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="agency-email">Email</Label>
                    <Input
                        id="agency-email"
                        v-model="details.email"
                        type="email"
                        required
                    />
                    <InputError :message="details.errors.email" />
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="agency-city">City</Label>
                        <Input
                            id="agency-city"
                            v-model="details.city"
                            required
                        />
                        <InputError :message="details.errors.city" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="agency-country">Country</Label>
                        <Input
                            id="agency-country"
                            v-model="details.country"
                            required
                        />
                        <InputError :message="details.errors.country" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="agency-address">Address (optional)</Label>
                    <Input id="agency-address" v-model="details.address" />
                    <InputError :message="details.errors.address" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editing = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="details.processing"
                        >Save</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
