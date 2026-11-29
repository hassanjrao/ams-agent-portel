<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ImageUp, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AirlineMark from '@/components/AirlineMark.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import admin from '@/routes/admin';

type Airline = {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
    logo_url: string | null;
    flight_groups_count: number;
};

defineProps<{ airlines: Airline[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Airlines', href: admin.airlines.index() }],
    },
});

const open = ref(false);
const editingId = ref<number | null>(null);
const currentLogo = ref<string | null>(null);
const form = useForm<{
    name: string;
    code: string;
    is_active: boolean;
    logo: File | null;
    remove_logo: boolean;
}>({ name: '', code: '', is_active: true, logo: null, remove_logo: false });

function openForm(airline?: Airline) {
    editingId.value = airline?.id ?? null;
    currentLogo.value = airline?.logo_url ?? null;
    form.defaults({
        name: airline?.name ?? '',
        code: airline?.code ?? '',
        is_active: airline?.is_active ?? true,
        logo: null,
        remove_logo: false,
    });
    form.reset();
    form.clearErrors();
    open.value = true;
}

// What the dialog shows: the file just picked, else the saved logo unless it's being removed.
const preview = computed(() => {
    if (form.logo) {
        return URL.createObjectURL(form.logo);
    }

    return form.remove_logo ? null : currentLogo.value;
});

function pick(event: Event) {
    form.logo = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.remove_logo = false;
}

function removeLogo() {
    form.logo = null;
    form.remove_logo = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => (open.value = false),
    };
    // A file can't go in a PUT, so an edit is a POST that Laravel reads as PUT.
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            admin.airlines.update.url(editingId.value),
            options,
        );
    } else {
        form.transform((data) => data).post(
            admin.airlines.store.url(),
            options,
        );
    }
}
</script>

<template>
    <Head title="Airlines" />

    <div class="flex w-full max-w-3xl flex-col gap-5 p-4 md:p-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1
                    class="font-display text-2xl font-semibold sm:text-[1.7rem]"
                >
                    Airlines
                </h1>
                <p class="text-sm text-muted-foreground">
                    Airlines you buy group seats on. Their logos show on the
                    agents' group list.
                </p>
            </div>
            <Button @click="openForm()"><Plus /> Add airline</Button>
        </div>

        <div class="panel overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="px-4 py-3 font-medium">Airline</th>
                        <th class="px-4 py-3 font-medium">Code</th>
                        <th class="px-4 py-3 font-medium">Groups</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="airline in airlines" :key="airline.id">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <AirlineMark
                                    :code="airline.code"
                                    :name="airline.name"
                                    :logo="airline.logo_url"
                                />
                                <span class="font-medium">{{
                                    airline.name
                                }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono">{{ airline.code }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            {{ airline.flight_groups_count }}
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge
                                :status="
                                    airline.is_active ? 'active' : 'closed'
                                "
                            />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Button
                                size="icon-sm"
                                variant="ghost"
                                aria-label="Edit airline"
                                @click="openForm(airline)"
                                ><Pencil
                            /></Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Dialog v-model:open="open">
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit airline' : 'Add airline'
                    }}</DialogTitle>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="airline-name">Name</Label>
                    <Input id="airline-name" v-model="form.name" required />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="airline-code">Code (IATA)</Label>
                    <Input
                        id="airline-code"
                        v-model="form.code"
                        maxlength="3"
                        placeholder="SV"
                        class="uppercase"
                        required
                    />
                    <InputError :message="form.errors.code" />
                </div>
                <div class="grid gap-2">
                    <Label>Logo</Label>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-16 w-40 shrink-0 items-center justify-center rounded-xl border bg-white p-2"
                        >
                            <img
                                v-if="preview"
                                :src="preview"
                                alt=""
                                class="max-h-full max-w-full object-contain"
                            />
                            <span v-else class="text-xs text-muted-foreground"
                                >No logo</span
                            >
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                as-child
                            >
                                <label class="cursor-pointer"
                                    ><ImageUp /> Upload
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="sr-only"
                                        @change="pick"
                                /></label>
                            </Button>
                            <Button
                                v-if="preview"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-destructive hover:text-destructive"
                                @click="removeLogo"
                                ><Trash2 /> Remove</Button
                            >
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        PNG, JPG or WebP up to 1 MB; a wide logo on a white or
                        clear background looks best. Left empty, known airlines
                        get their logo automatically.
                    </p>
                    <InputError :message="form.errors.logo" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Active (offered when creating groups)
                </label>
                <DialogFooter>
                    <Button type="submit" :disabled="form.processing"
                        >Save</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
