<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Bell, Mail, Plus, Send, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { edit, test, update } from '@/routes/admin/notifications';

const props = defineProps<{
    emails: string[];
    isUsingDefault: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notification Emails', href: edit.url() }],
    },
});

const form = useForm({
    emails: props.emails.length ? [...props.emails] : [''],
});

const sendingTest = ref(false);

function addEmail(): void {
    if (form.emails.length < 10) {
        form.emails.push('');
    }
}

function removeEmail(index: number): void {
    form.emails.splice(index, 1);

    if (form.emails.length === 0) {
        form.emails.push('');
    }
}

function save(): void {
    form.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => form.defaults({ emails: [...form.emails.filter((email) => email.trim() !== '')] }),
    });
}

function sendTest(): void {
    sendingTest.value = true;
    router.post(test.url(), {}, {
        preserveScroll: true,
        onFinish: () => (sendingTest.value = false),
    });
}

function emailError(index: number): string | undefined {
    return (form.errors as Record<string, string | undefined>)[`emails.${index}`];
}
</script>

<template>
    <Head title="Admin — Notification Emails" />

    <div class="mx-auto max-w-2xl space-y-6 p-6">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-black text-foreground">
                <Bell class="h-6 w-6 text-amber-500" /> Notification Emails
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                These addresses receive every site notification: new trip bookings, merch orders paid with M-Pesa, and contact form messages.
            </p>
        </div>

        <div
            v-if="isUsingDefault"
            class="rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-sm text-amber-700 dark:text-amber-300"
        >
            No addresses saved yet. Notifications are going to the default address <strong>{{ emails[0] }}</strong>. Save the list below to change it.
        </div>

        <form class="space-y-4 rounded-2xl border border-border bg-card p-6" @submit.prevent="save">
            <p v-if="form.errors.emails" class="text-sm text-red-500">{{ form.errors.emails }}</p>

            <div v-for="(email, index) in form.emails" :key="index">
                <label :for="`notification-email-${index}`" class="sr-only">Notification email {{ index + 1 }}</label>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <Mail class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            :id="`notification-email-${index}`"
                            v-model="form.emails[index]"
                            type="email"
                            autocomplete="email"
                            placeholder="name@example.com"
                            class="w-full rounded-lg border bg-background py-2.5 pr-3 pl-9 text-sm text-foreground placeholder-muted-foreground focus:border-ring focus:outline-none"
                            :class="emailError(index) ? 'border-red-500' : 'border-input'"
                        />
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-border p-2.5 text-muted-foreground transition hover:border-red-400 hover:text-red-500 disabled:opacity-40"
                        :disabled="form.emails.length === 1"
                        :aria-label="`Remove ${email || 'email'}`"
                        @click="removeEmail(index)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
                <p v-if="emailError(index)" class="mt-1 text-xs text-red-500">{{ emailError(index) }}</p>
            </div>

            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-border px-3 py-2 text-sm font-semibold text-muted-foreground transition hover:border-amber-400 hover:text-amber-500 disabled:opacity-40"
                :disabled="form.emails.length >= 10"
                @click="addEmail"
            >
                <Plus class="h-4 w-4" /> Add another email
            </button>

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between">
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground transition hover:border-amber-400 hover:text-amber-500 disabled:opacity-50"
                    :disabled="sendingTest || form.isDirty"
                    :title="form.isDirty ? 'Save your changes first' : 'Send a test email to every saved address'"
                    @click="sendTest"
                >
                    <Send class="h-4 w-4" /> {{ sendingTest ? 'Sending…' : 'Send test email' }}
                </button>
                <button
                    type="submit"
                    class="rounded-xl bg-amber-400 px-6 py-2.5 text-sm font-bold text-slate-900 transition hover:bg-amber-300 disabled:opacity-50"
                    :disabled="form.processing || !form.isDirty"
                >
                    {{ form.processing ? 'Saving…' : 'Save emails' }}
                </button>
            </div>
        </form>

        <p class="text-xs text-muted-foreground">
            Customers also get their own branded confirmation email (with their trip pass link for bookings) when their payment succeeds.
        </p>
    </div>
</template>
