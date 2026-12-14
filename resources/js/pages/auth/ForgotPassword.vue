<script lang="ts" setup>
import { Form } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Lupa Kata Sandi',
        description:
            'Masukkan alamat email akun Anda untuk menerima tautan atur ulang kata sandi.',
        icon: KeyRound,
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <div class="space-y-6">
        <div
            v-if="status"
            class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm font-medium text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300"
        >
            {{ status }}
        </div>

        <Form v-slot="{ errors, processing }" :action="email()">
            <div class="grid gap-2">
                <Label for="email">Alamat Email</Label>
                <Input
                    id="email"
                    autocomplete="email"
                    autofocus
                    name="email"
                    placeholder="nama@monev.ac.id"
                    required
                    type="email"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="my-6 flex items-center justify-start">
                <Button
                    :disabled="processing"
                    class="h-10 w-full"
                    data-test="email-password-reset-link-button"
                    type="submit"
                >
                    <Spinner v-if="processing" />
                    Kirim Tautan Atur Ulang
                </Button>
            </div>
        </Form>

        <div class="space-x-1 text-center text-sm text-muted-foreground">
            <span>Sudah ingat kata sandi?</span>
            <TextLink :href="login()">Kembali ke halaman masuk</TextLink>
        </div>
    </div>
</template>
