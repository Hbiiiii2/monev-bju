<script lang="ts" setup>
import { Form } from '@inertiajs/vue3';
import { Key } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Masuk ke MONEV BJU',
        description: 'Masukkan email dan kata sandi akun institusi Anda',
        icon: Key,
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <Form
        v-slot="{ errors, processing }"
        :reset-on-success="['password']"
        class="flex flex-col gap-6"
        :action="store()"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="email">Alamat Email</Label>
                <Input
                    id="email"
                    :tabindex="1"
                    autocomplete="email"
                    autofocus
                    name="email"
                    placeholder="nama@monev.ac.id"
                    required
                    type="email"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Kata Sandi</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        :tabindex="5"
                        class="text-sm"
                    >
                        Lupa kata sandi?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    :tabindex="2"
                    autocomplete="current-password"
                    name="password"
                    placeholder="Masukkan kata sandi"
                    required
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label class="flex items-center space-x-3" for="remember">
                    <Checkbox id="remember" :tabindex="3" name="remember" />
                    <span>Ingat saya</span>
                </Label>
            </div>

            <Button
                :disabled="processing"
                :tabindex="4"
                class="mt-2 h-10 w-full"
                data-test="login-button"
                type="submit"
            >
                <Spinner v-if="processing" />
                Masuk
            </Button>
        </div>
    </Form>
</template>
