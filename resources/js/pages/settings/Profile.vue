<script lang="ts" setup>
import { Form, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { badgeClasses } from '@/lib/badgeColors';
import { edit } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profil Akun',
                href: edit(),
                icon: 'settings-2',
            },
        ],
    },
});

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const name = ref(user.value?.name ?? '');
const email = ref(user.value?.email ?? '');

watch(user, (nextUser) => {
    if (nextUser) {
        name.value = nextUser.name;
        email.value = nextUser.email;
    }
});

const organizationNames = computed(() =>
    user.value?.organization_names && user.value.organization_names.length > 0
        ? user.value.organization_names.join(', ')
        : null,
);
</script>

<template>
    <div class="space-y-8">
        <section class="space-y-4">
            <Heading
                description="Ringkasan identitas institusi dan hak akses akun Anda."
                title="Informasi Akun"
                variant="small"
            />

            <dl
                v-if="user"
                class="grid gap-4 rounded-xl border border-border bg-muted/30 p-4 sm:grid-cols-2"
            >
                <div class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Peran
                    </dt>
                    <dd class="text-sm font-medium text-foreground">
                        {{ user.role_label ?? user.role }}
                    </dd>
                </div>

                <div class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Status Akun
                    </dt>
                    <dd>
                        <Badge
                            :class="
                                badgeClasses(user.is_active ? 'green' : 'red')
                            "
                            variant="outline"
                        >
                            {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                        </Badge>
                    </dd>
                </div>

                <div class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Kampus / Unit
                    </dt>
                    <dd class="text-sm font-medium text-foreground">
                        {{ user.campus_name ?? 'Lintas Kampus' }}
                    </dd>
                </div>

                <div v-if="user.internship_partner_name" class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Mitra Magang
                    </dt>
                    <dd class="text-sm font-medium text-foreground">
                        {{ user.internship_partner_name }}
                    </dd>
                </div>

                <div v-if="organizationNames" class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Organisasi
                    </dt>
                    <dd class="text-sm font-medium text-foreground">
                        {{ organizationNames }}
                    </dd>
                </div>

                <div v-if="user.organization_term" class="space-y-1">
                    <dt class="text-xs font-medium text-muted-foreground">
                        Masa Jabatan
                    </dt>
                    <dd class="text-sm font-medium text-foreground">
                        {{ user.organization_term }}
                    </dd>
                </div>
            </dl>
        </section>

        <Separator />

        <section class="space-y-6">
            <Heading
                description="Perbarui nama lengkap dan alamat email akun Anda."
                title="Informasi Profil"
                variant="small"
            />

            <Form
                v-slot="{ errors, processing }"
                :action="ProfileController.update()"
                :options="{
                    preserveScroll: true,
                }"
                class="max-w-xl space-y-6"
            >
                <div class="grid gap-2">
                    <Label for="name">Nama Lengkap</Label>
                    <Input
                        id="name"
                        v-model="name"
                        autocomplete="name"
                        class="mt-1 block w-full"
                        name="name"
                        placeholder="Masukkan nama lengkap"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Alamat Email</Label>
                    <Input
                        id="email"
                        v-model="email"
                        autocomplete="username"
                        class="mt-1 block w-full"
                        name="email"
                        placeholder="nama@monev.ac.id"
                        required
                        type="email"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                        type="submit"
                    >
                        <Spinner v-if="processing" />
                        Simpan Perubahan
                    </Button>
                </div>
            </Form>
        </section>
    </div>
</template>
