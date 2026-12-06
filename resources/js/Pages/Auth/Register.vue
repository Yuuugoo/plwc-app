<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    request_note: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout
        title="Request an account"
        subtitle="Accounts are for members of our church. A church leader will review your request before you can sign in."
    >
        <Head title="Request an account" />

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="name" value="Full name" />
                <TextInput id="name" type="text" class="mt-1.5" v-model="form.name" required autofocus autocomplete="name" />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1.5" v-model="form.email" required autocomplete="username" placeholder="you@example.com" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="request_note" value="How are you connected to PLWC? (optional)" />
                <textarea
                    id="request_note"
                    v-model="form.request_note"
                    rows="2"
                    maxlength="500"
                    class="mt-1.5 block w-full rounded-xl border-slate-300 px-4 py-2.5 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="e.g. Youth group, attending since 2023"
                ></textarea>
                <p class="mt-1 text-xs text-slate-500">This helps leaders recognise you.</p>
                <InputError class="mt-2" :message="form.errors.request_note" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <InputLabel for="password" value="Password" />
                    <TextInput id="password" type="password" class="mt-1.5" v-model="form.password" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password" />
                </div>
                <div>
                    <InputLabel for="password_confirmation" value="Confirm password" />
                    <TextInput id="password_confirmation" type="password" class="mt-1.5" v-model="form.password_confirmation" required autocomplete="new-password" />
                    <InputError class="mt-2" :message="form.errors.password_confirmation" />
                </div>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60"
            >
                {{ form.processing ? 'Sending request…' : 'Send request' }}
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-slate-600">
            Already approved?
            <Link :href="route('login')" class="font-semibold text-indigo-600 hover:text-indigo-700">Sign in</Link>
        </p>
    </GuestLayout>
</template>
