<script lang="ts" setup>
import { Form } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Atur Ulang Kata Sandi',
        description: 'Masukkan kata sandi baru untuk akun Anda di bawah ini.',
        icon: KeyRound,
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
    <div class="space-y-6">
        <Form
            v-slot="{ errors, processing }"
            :action="update()"
            :reset-on-success="['password', 'password_confirmation']"
            :transform="
                (data) => ({ ...data, token: props.token, email: inputEmail })
            "
        >
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email">Alamat Email</Label>
                    <Input
                        id="email"
                        v-model="inputEmail"
                        :readonly="props.email !== ''"
                        autocomplete="email"
                        class="mt-1 block w-full"
                        name="email"
                        required
                        type="email"
                    />
                    <InputError :message="errors.email" class="mt-1" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Kata Sandi Baru</Label>
                    <PasswordInput
                        id="password"
                        :passwordrules="passwordRules"
                        autocomplete="new-password"
                        autofocus
                        class="mt-1 block w-full"
                        name="password"
                        placeholder="Masukkan kata sandi baru"
                        required
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">
                        Konfirmasi Kata Sandi
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        :passwordrules="passwordRules"
                        autocomplete="new-password"
                        class="mt-1 block w-full"
                        name="password_confirmation"
                        placeholder="Ulangi kata sandi baru"
                        required
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    :disabled="processing"
                    class="mt-2 h-10 w-full"
                    data-test="reset-password-button"
                    type="submit"
                >
                    <Spinner v-if="processing" />
                    Simpan Kata Sandi Baru
                </Button>
            </div>
        </Form>

        <div class="text-center text-sm text-muted-foreground">
            <TextLink :href="login()">Kembali ke halaman masuk</TextLink>
        </div>
    </div>
</template>
