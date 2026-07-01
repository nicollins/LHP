<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{ eventId: string }>();

const form = useForm({
    name: '',
    email: '',
    status: 'interested',
});

const statuses: { value: string; label: string }[] = [
    { value: 'interested', label: "I'm interested" },
    { value: 'attending', label: "I'm attending" },
];

const cta = computed(() =>
    form.status === 'attending' ? 'Confirm attendance' : 'Register interest',
);

function submit(): void {
    form.post(`/events/${props.eventId}/attendees`, {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'email'),
    });
}
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="submit">
        <div class="grid grid-cols-2 gap-2 rounded-lg border bg-muted/40 p-1">
            <button
                v-for="option in statuses"
                :key="option.value"
                type="button"
                class="rounded-md px-3 py-1.5 text-sm font-medium transition-all"
                :class="
                    form.status === option.value
                        ? 'bg-background text-foreground shadow-sm'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="form.status = option.value"
            >
                {{ option.label }}
            </button>
        </div>

        <div class="flex flex-col gap-1.5">
            <Label for="attendee-name">Name</Label>
            <Input
                id="attendee-name"
                v-model="form.name"
                type="text"
                placeholder="Ada Lovelace"
                autocomplete="name"
            />
            <InputError :message="form.errors.name" />
        </div>

        <div class="flex flex-col gap-1.5">
            <Label for="attendee-email">Email</Label>
            <Input
                id="attendee-email"
                v-model="form.email"
                type="email"
                placeholder="ada@example.com"
                autocomplete="email"
            />
            <InputError :message="form.errors.email" />
        </div>

        <Button type="submit" :disabled="form.processing" class="w-full">
            <Loader2 v-if="form.processing" class="size-4 animate-spin" />
            {{ cta }}
        </Button>

        <p class="text-center text-xs text-muted-foreground">
            We'll email you a confirmation and reminders before the event.
        </p>
    </form>
</template>
