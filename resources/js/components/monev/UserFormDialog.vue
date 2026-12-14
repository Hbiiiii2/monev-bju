<script lang="ts" setup>
import { useForm } from '@inertiajs/vue3';
import {
    Award,
    Briefcase,
    Building2,
    Check,
    GraduationCap,
    ShieldAlert,
    ShieldCheck,
    UserCheck,
    UserPlus,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, watch } from 'vue';
import UserController from '@/actions/App/Http/Controllers/UserController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { badgeClasses } from '@/lib/badgeColors';
import type { RoleOption } from '@/types/monev';
import type { FieldOption, ResourceRow } from '@/types/resource';

const props = defineProps<{
    open: boolean;
    editingRow: ResourceRow | null;
    roleOptions: RoleOption[];
    campusOptions: FieldOption[];
    organizationTypeOptions: FieldOption[];
    internshipPartnerOptions: FieldOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isEditing = computed(() => props.editingRow !== null);

const form = useForm({
    name: '',
    email: '',
    role: 'organization_chair',
    campus_id: '__none__',
    internship_partner_id: '__none__',
    password: '',
    is_active: true,
    organization_name: '',
    organization_type: 'hima',
    appointment_valid_from: `${new Date().getFullYear()}-01-01`,
    appointment_valid_until: '',
    create_student_profile: false,
    nim: '',
    study_program: '',
    entry_year: String(new Date().getFullYear()),
});

const roleIconMap: Record<string, Component> = {
    super_admin: ShieldAlert,
    campus_head: ShieldCheck,
    scholarship_staff: Award,
    academic_staff: Building2,
    internship_pic: Briefcase,
    organization_chair: UserCheck,
    student: GraduationCap,
};

watch(
    () => [props.open, props.editingRow] as const,
    ([isOpen, row]) => {
        if (!isOpen) {
            return;
        }

        form.clearErrors();

        if (row !== null) {
            form.name = String(row.name ?? '');
            form.email = String(row.email ?? '');
            form.role = String(row.role ?? 'student');
            form.campus_id = row.campus_id ? String(row.campus_id) : '__none__';
            form.internship_partner_id = row.internship_partner_id
                ? String(row.internship_partner_id)
                : '__none__';
            form.password = '';
            form.is_active = Boolean(row.is_active ?? true);
            form.organization_name = String(row.organization_name ?? '');
            form.organization_type = String(row.organization_type ?? 'hima');
            form.appointment_valid_from = String(
                row.appointment_valid_from ??
                    `${new Date().getFullYear()}-01-01`,
            );
            form.appointment_valid_until = String(
                row.appointment_valid_until ?? '',
            );
            form.create_student_profile = false;
            form.nim = '';
            form.study_program = '';
            form.entry_year = String(new Date().getFullYear());
        } else {
            form.name = '';
            form.email = '';
            form.role = 'organization_chair';
            form.campus_id =
                props.campusOptions.length === 1
                    ? String(props.campusOptions[0].value)
                    : '__none__';
            form.internship_partner_id = '__none__';
            form.password = '';
            form.is_active = true;
            form.organization_name = '';
            form.organization_type = 'hima';
            form.appointment_valid_from = `${new Date().getFullYear()}-01-01`;
            form.appointment_valid_until = '';
            form.create_student_profile = false;
            form.nim = '';
            form.study_program = '';
            form.entry_year = String(new Date().getFullYear());
        }
    },
);

function submitForm(): void {
    form.transform((data) => ({
        name: data.name,
        email: data.email,
        role: data.role,
        campus_id:
            data.campus_id && data.campus_id !== '__none__'
                ? Number(data.campus_id)
                : null,
        internship_partner_id:
            data.role === 'internship_pic' &&
            data.internship_partner_id !== '__none__'
                ? Number(data.internship_partner_id)
                : null,
        password: data.password !== '' ? data.password : null,
        is_active: data.is_active,
        organization_name:
            data.role === 'organization_chair' ? data.organization_name : null,
        organization_type:
            data.role === 'organization_chair' ? data.organization_type : null,
        appointment_valid_from:
            data.role === 'organization_chair' && data.appointment_valid_from
                ? data.appointment_valid_from
                : null,
        appointment_valid_until:
            data.role === 'organization_chair' && data.appointment_valid_until
                ? data.appointment_valid_until
                : null,
        create_student_profile:
            !isEditing.value && data.role === 'student'
                ? data.create_student_profile
                : false,
        nim:
            !isEditing.value &&
            data.role === 'student' &&
            data.create_student_profile
                ? data.nim
                : null,
        study_program:
            !isEditing.value &&
            data.role === 'student' &&
            data.create_student_profile
                ? data.study_program
                : null,
        entry_year:
            !isEditing.value &&
            data.role === 'student' &&
            data.create_student_profile
                ? Number(data.entry_year)
                : null,
    }));

    if (isEditing.value && props.editingRow) {
        form.put(UserController.update(props.editingRow.id).url, {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(UserController.store().url, {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl"
        >
            <DialogHeader
                class="shrink-0 border-b border-border px-5 py-4 pr-12 sm:px-6"
            >
                <DialogTitle class="flex items-center gap-2 text-lg">
                    <UserPlus class="size-5 text-primary" />
                    {{
                        isEditing
                            ? 'Ubah Akun Pengguna & Peran'
                            : 'Tambah Pengguna Baru'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Pilih peran pengguna sesuai kewenangan. Gunakan peran
                    <strong>Ketua Organisasi / HIMA</strong> untuk akun khusus
                    approval organisasi yang terpisah dari akun mahasiswa.
                </DialogDescription>
            </DialogHeader>

            <form
                id="user-account-form"
                class="min-w-0 flex-1 space-y-5 overflow-x-hidden overflow-y-auto px-5 py-4 sm:px-6"
                @submit.prevent="submitForm"
            >
                <div class="space-y-2.5">
                    <Label>Pilih Peran Akun *</Label>
                    <div class="grid gap-2.5 sm:grid-cols-2 [&>*]:min-w-0">
                        <button
                            v-for="opt in roleOptions"
                            :key="opt.value"
                            :class="[
                                form.role === opt.value
                                    ? 'border-primary bg-primary/5 ring-2 ring-primary/20'
                                    : 'border-border bg-card hover:border-primary/40 hover:bg-muted/40',
                                opt.value === 'organization_chair'
                                    ? 'sm:col-span-2'
                                    : '',
                            ]"
                            class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition-all"
                            type="button"
                            @click="form.role = opt.value"
                        >
                            <div
                                :class="badgeClasses(opt.color)"
                                class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset"
                            >
                                <component
                                    :is="roleIconMap[opt.value] ?? UserCheck"
                                    class="size-4.5"
                                />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ opt.label }}
                                    </span>
                                    <span
                                        v-if="
                                            opt.value === 'organization_chair'
                                        "
                                        :class="badgeClasses('violet')"
                                        class="rounded-md px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                                    >
                                        Akun Khusus Approval HIMA / Ormawa
                                    </span>
                                    <Check
                                        v-else-if="form.role === opt.value"
                                        class="size-4 text-primary"
                                    />
                                </div>
                                <p
                                    v-if="opt.description"
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{ opt.description }}
                                </p>
                            </div>
                        </button>
                    </div>
                    <InputError :message="form.errors.role" />
                </div>

                <!-- Contextual fields for Organization Chair -->
                <div
                    v-if="form.role === 'organization_chair'"
                    class="space-y-4 rounded-xl border border-violet-500/30 bg-violet-500/5 p-4"
                >
                    <div>
                        <p class="text-sm font-semibold text-foreground">
                            Identitas Organisasi / HIMA yang Dipimpin
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Nama organisasi ini akan otomatis tersedia pada form
                            Keanggotaan Organisasi mahasiswa dan tidak tercampur
                            dengan akun mahasiswa.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3 [&>*]:min-w-0">
                        <div class="sm:col-span-2">
                            <Label for="user-org-name"
                                >Nama Organisasi / HIMA *</Label
                            >
                            <Input
                                id="user-org-name"
                                v-model="form.organization_name"
                                class="mt-1"
                                placeholder="Contoh: HIMA Teknik Informatika / BEM"
                                required
                            />
                            <InputError
                                :message="form.errors.organization_name"
                                class="mt-1"
                            />
                        </div>

                        <div>
                            <Label for="user-org-type">Jenis Organisasi</Label>
                            <Select v-model="form.organization_type">
                                <SelectTrigger
                                    id="user-org-type"
                                    class="mt-1 bg-white dark:bg-input/30"
                                >
                                    <SelectValue placeholder="Pilih jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="t in organizationTypeOptions"
                                        :key="t.value"
                                        :value="String(t.value)"
                                    >
                                        {{ t.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="form.errors.organization_type"
                                class="mt-1"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 [&>*]:min-w-0">
                        <div>
                            <Label for="user-appt-from"
                                >Mulai Masa Jabatan</Label
                            >
                            <Input
                                id="user-appt-from"
                                v-model="form.appointment_valid_from"
                                class="mt-1 bg-white dark:bg-input/30"
                                type="date"
                            />
                            <InputError
                                :message="form.errors.appointment_valid_from"
                                class="mt-1"
                            />
                        </div>
                        <div>
                            <Label for="user-appt-until"
                                >Akhir Masa Jabatan (Opsional)</Label
                            >
                            <Input
                                id="user-appt-until"
                                v-model="form.appointment_valid_until"
                                class="mt-1 bg-white dark:bg-input/30"
                                type="date"
                            />
                            <InputError
                                :message="form.errors.appointment_valid_until"
                                class="mt-1"
                            />
                        </div>
                    </div>
                </div>

                <!-- Contextual fields for Mentor Magang -->
                <div
                    v-if="form.role === 'internship_pic'"
                    class="space-y-3 rounded-xl border border-amber-500/30 bg-amber-500/5 p-4"
                >
                    <div>
                        <p class="text-sm font-semibold text-foreground">
                            Unit / Mitra Magang yang Dikelola
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Akun mentor hanya melihat, menyetujui logbook, dan
                            menilai mahasiswa magang pada unit/perusahaan yang
                            dipilih.
                        </p>
                    </div>

                    <div>
                        <Label for="user-internship-partner">
                            Unit / Mitra Magang
                        </Label>
                        <Select v-model="form.internship_partner_id">
                            <SelectTrigger
                                id="user-internship-partner"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue
                                    placeholder="Belum ditentukan (atur per penempatan)"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__none__">
                                    Belum ditentukan (atur per penempatan)
                                </SelectItem>
                                <SelectItem
                                    v-for="partner in internshipPartnerOptions"
                                    :key="String(partner.value)"
                                    :value="String(partner.value)"
                                >
                                    {{ partner.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="form.errors.internship_partner_id"
                            class="mt-1"
                        />
                    </div>
                </div>

                <!-- Core Account Fields -->
                <div class="grid gap-4 sm:grid-cols-2 [&>*]:min-w-0">
                    <div>
                        <Label for="user-name">Nama Lengkap *</Label>
                        <Input
                            id="user-name"
                            v-model="form.name"
                            class="mt-1"
                            placeholder="Contoh: Ketua HIMA TI"
                            required
                        />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>

                    <div>
                        <Label for="user-email">Email Institusi *</Label>
                        <Input
                            id="user-email"
                            v-model="form.email"
                            class="mt-1"
                            placeholder="contoh@monev.ac.id"
                            required
                            type="email"
                        />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>

                    <div>
                        <Label for="user-campus">Kampus</Label>
                        <Select v-model="form.campus_id">
                            <SelectTrigger
                                id="user-campus"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih kampus" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-if="campusOptions.length > 1"
                                    value="__none__"
                                >
                                    Lintas Kampus (Semua Kampus)
                                </SelectItem>
                                <SelectItem
                                    v-for="c in campusOptions"
                                    :key="c.value"
                                    :value="String(c.value)"
                                >
                                    {{ c.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="form.errors.campus_id"
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <Label for="user-password">
                            {{
                                isEditing
                                    ? 'Kata Sandi Baru (Opsional)'
                                    : 'Kata Sandi Awal *'
                            }}
                        </Label>
                        <PasswordInput
                            id="user-password"
                            v-model="form.password"
                            :required="!isEditing"
                            class="mt-1"
                            placeholder="Minimal 8 karakter"
                        />
                        <InputError
                            :message="form.errors.password"
                            class="mt-1"
                        />
                    </div>
                </div>

                <!-- Optional Student Profile Creation -->
                <div
                    v-if="!isEditing && form.role === 'student'"
                    class="space-y-3 rounded-xl border border-border bg-muted/20 p-4"
                >
                    <label
                        class="flex cursor-pointer items-center gap-2.5 text-sm font-medium"
                        for="create-student-profile"
                    >
                        <Checkbox
                            id="create-student-profile"
                            v-model="form.create_student_profile"
                        />
                        <span>
                            Sekaligus buat profil Awardee (NIM &amp; Program
                            Studi)
                        </span>
                    </label>

                    <div
                        v-if="form.create_student_profile"
                        class="grid gap-3 pt-1 sm:grid-cols-3 [&>*]:min-w-0"
                    >
                        <div>
                            <Label for="student-nim">NIM *</Label>
                            <Input
                                id="student-nim"
                                v-model="form.nim"
                                class="mt-1"
                                placeholder="2025010001"
                                required
                            />
                            <InputError
                                :message="form.errors.nim"
                                class="mt-1"
                            />
                        </div>
                        <div>
                            <Label for="student-prodi">Program Studi *</Label>
                            <Input
                                id="student-prodi"
                                v-model="form.study_program"
                                class="mt-1"
                                placeholder="Teknik Informatika"
                                required
                            />
                            <InputError
                                :message="form.errors.study_program"
                                class="mt-1"
                            />
                        </div>
                        <div>
                            <Label for="student-year">Angkatan *</Label>
                            <Input
                                id="student-year"
                                v-model="form.entry_year"
                                class="mt-1"
                                max="2100"
                                min="2000"
                                required
                                type="number"
                            />
                            <InputError
                                :message="form.errors.entry_year"
                                class="mt-1"
                            />
                        </div>
                    </div>
                </div>

                <label
                    class="flex cursor-pointer items-center gap-2.5 text-sm"
                    for="user-is-active"
                >
                    <Checkbox id="user-is-active" v-model="form.is_active" />
                    <span>Akun Aktif (dapat login ke sistem)</span>
                </label>
            </form>

            <DialogFooter
                class="shrink-0 border-t border-border bg-muted/20 px-5 py-3.5 sm:px-6"
            >
                <Button
                    :disabled="form.processing"
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    Batal
                </Button>
                <Button
                    :disabled="form.processing"
                    form="user-account-form"
                    type="submit"
                >
                    {{ isEditing ? 'Simpan Perubahan' : 'Buat Akun Pengguna' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
