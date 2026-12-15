<script lang="ts" setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ContributionActivityController from '@/actions/App/Http/Controllers/ContributionActivityController';
import MultiImageUploader from '@/components/monev/MultiImageUploader.vue';
import type { SearchableSelectOption } from '@/components/SearchableSelect.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Badge } from '@/components/ui/badge';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    firstIndexedFieldError,
    notifyFormValidationErrors,
} from '@/lib/inertiaErrors';
import type {
    CampusEventOption,
    ContributionCategoryOption,
    ContributionFormType,
    EvidenceAttachmentItem,
    OrganizationOption,
} from '@/types/monev';
import type { FieldOption, ResourceRow } from '@/types/resource';

const props = withDefaults(
    defineProps<{
        open: boolean;
        editingRow: ResourceRow | null;
        periodOptions: FieldOption[];
        categoryOptions: ContributionCategoryOption[];
        achievementLevelOptions: FieldOption[];
        achievementTypeOptions: FieldOption[];
        organizationOptions?: OrganizationOption[];
        organizationChairOptions: FieldOption[];
        campusEventOptions?: CampusEventOption[];
        socialPlatformOptions?: FieldOption[];
    }>(),
    {
        organizationOptions: () => [],
        campusEventOptions: () => [],
        socialPlatformOptions: () => [
            { value: 'Instagram', label: 'Instagram' },
            { value: 'Facebook', label: 'Facebook' },
            { value: 'Twitter / X', label: 'Twitter / X' },
            { value: 'Threads', label: 'Threads' },
            { value: 'TikTok', label: 'TikTok' },
            { value: 'YouTube', label: 'YouTube' },
            { value: 'LinkedIn', label: 'LinkedIn' },
        ],
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const textareaClass =
    'flex min-h-24 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30';

const page = usePage();
const serverErrors = computed(
    () => (page.props.errors ?? {}) as Record<string, string | undefined>,
);

const isEditing = computed(() => props.editingRow !== null);
const existingAttachments = ref<EvidenceAttachmentItem[]>([]);
const formElement = ref<HTMLFormElement | null>(null);
const isAutoAssignedPeriod = computed(() => props.periodOptions.length === 1);
const autoAssignedPeriodLabel = computed(
    () => props.periodOptions[0]?.label ?? '',
);

const form = useForm({
    evaluation_period_id: '',
    contribution_category_id: '',
    organization_id: '',
    campus_event_id: '',
    title: '',
    description: '',
    output_result: '',
    platform: '',
    competition_rank: '',
    activity_date: '',
    started_at: '',
    ended_at: '',
    membership_ended_at: '',
    role_in_activity: '',
    jobdesk: '',
    organizer: '',
    decree_number: '',
    location: '',
    evidence_url: '',
    achievement_level_id: '',
    achievement_type_id: '',
    field_of_achievement: '',
    organization_chair_user_id: '',
    attachments: [] as File[],
    removed_attachment_ids: [] as number[],
    submit_now: false,
    auto_draft: false,
});

const selectedCategory = computed<ContributionCategoryOption | undefined>(() =>
    props.categoryOptions.find(
        (cat) => String(cat.value) === form.contribution_category_id,
    ),
);

const formType = computed<ContributionFormType>(
    () => selectedCategory.value?.form_type ?? 'participant_delegate',
);

const supportsCampusEvent = computed<boolean>(
    () =>
        formType.value === 'participant_delegate' ||
        formType.value === 'committee',
);

const selectedCampusEvent = computed<CampusEventOption | undefined>(() =>
    props.campusEventOptions.find(
        (ev) => String(ev.value) === form.campus_event_id,
    ),
);

const manualCampusEventOption: SearchableSelectOption = {
    value: '__manual__',
    label: 'Isi Manual (Kegiatan tidak ada di daftar)',
};

const campusEventSelectOptions = computed<SearchableSelectOption[]>(() =>
    props.campusEventOptions.map((ev) => ({
        value: String(ev.value),
        label: `[${ev.event_type_label}] ${ev.label}`,
        searchText: `${ev.event_type_label} ${ev.label} ${ev.location} ${ev.organizer ?? ''}`,
        description: ev.organizer
            ? `${ev.location} · ${ev.organizer}`
            : ev.location,
    })),
);

const effectivePlatformOptions = computed<FieldOption[]>(() => {
    const base = props.socialPlatformOptions;

    if (
        form.platform &&
        !base.some((opt) => String(opt.value) === form.platform)
    ) {
        return [{ value: form.platform, label: form.platform }, ...base];
    }

    return base;
});

watch(
    () => [props.open, props.editingRow] as const,
    ([isOpen, row]) => {
        if (!isOpen) {
            return;
        }

        form.clearErrors();

        if (row !== null) {
            form.evaluation_period_id = isAutoAssignedPeriod.value
                ? String(props.periodOptions[0].value)
                : String(row.evaluation_period_id ?? '');
            form.contribution_category_id = String(
                row.contribution_category_id ?? '',
            );
            form.organization_id = row.organization_id
                ? String(row.organization_id)
                : '';
            form.campus_event_id = row.campus_event_id
                ? String(row.campus_event_id)
                : '';
            form.title = String(row.title ?? '');
            form.description = String(row.description ?? '');
            form.output_result = String(row.output_result ?? '');
            form.platform = String(row.platform ?? '');
            form.competition_rank = String(row.competition_rank ?? '');
            form.activity_date = String(row.activity_date_input ?? '');
            form.started_at = String(row.started_at_input ?? '');
            form.ended_at = String(row.ended_at_input ?? '');
            form.membership_ended_at = String(
                row.membership_ended_at_input ?? '',
            );
            form.role_in_activity = String(row.role_in_activity ?? '');
            form.jobdesk = String(row.jobdesk ?? '');
            form.organizer = String(row.organizer ?? '');
            form.decree_number = String(row.decree_number ?? '');
            form.location = String(row.location ?? '');
            form.evidence_url = String(row.evidence_url ?? '');
            form.achievement_level_id = row.achievement_level_id
                ? String(row.achievement_level_id)
                : '';
            form.achievement_type_id = row.achievement_type_id
                ? String(row.achievement_type_id)
                : '';
            form.field_of_achievement = String(row.field_of_achievement ?? '');
            form.organization_chair_user_id = row.organization_chair_user_id
                ? String(row.organization_chair_user_id)
                : '';
            form.attachments = [];
            form.removed_attachment_ids = [];
            form.submit_now = false;
            form.auto_draft = false;
            existingAttachments.value = Array.isArray(row.attachments)
                ? (row.attachments as EvidenceAttachmentItem[])
                : [];
        } else {
            form.evaluation_period_id = props.periodOptions[0]
                ? String(props.periodOptions[0].value)
                : '';
            form.contribution_category_id = props.categoryOptions[0]
                ? String(props.categoryOptions[0].value)
                : '';
            form.organization_id = '';
            form.campus_event_id = '';
            form.title = '';
            form.description = '';
            form.output_result = '';
            form.platform = '';
            form.competition_rank = '';
            form.activity_date = '';
            form.started_at = '';
            form.ended_at = '';
            form.membership_ended_at = '';
            form.role_in_activity = '';
            form.jobdesk = '';
            form.organizer = '';
            form.decree_number = '';
            form.location = '';
            form.evidence_url = '';
            form.achievement_level_id = '';
            form.achievement_type_id = '';
            form.field_of_achievement = '';
            form.organization_chair_user_id = '';
            form.attachments = [];
            form.removed_attachment_ids = [];
            form.submit_now = false;
            form.auto_draft = false;
            existingAttachments.value = [];
        }

        form.defaults();
    },
);

function handleCampusEventSelect(value: unknown): void {
    const raw = String(value ?? '');

    if (raw === '__manual__' || raw === '') {
        form.campus_event_id = '';

        return;
    }

    form.campus_event_id = raw;
    const selected = props.campusEventOptions.find(
        (ev) => String(ev.value) === raw,
    );

    if (!selected) {
        return;
    }

    form.title = selected.label;

    if (selected.started_at_input) {
        form.started_at = selected.started_at_input;
    }

    form.ended_at = selected.ended_at_input ?? '';
    form.location = selected.location;
    form.organizer = selected.organizer ?? '';

    if (formType.value === 'committee') {
        form.description = selected.description ?? '';
    }
}

function setSelectField(
    field:
        | 'evaluation_period_id'
        | 'contribution_category_id'
        | 'achievement_level_id'
        | 'achievement_type_id'
        | 'organization_chair_user_id'
        | 'platform',
    value: unknown,
): void {
    form[field] = String(value ?? '');
}

function hasAutoDraftableContent(): boolean {
    if (props.editingRow !== null) {
        return (
            form.isDirty ||
            form.attachments.length > 0 ||
            form.removed_attachment_ids.length > 0
        );
    }

    if (!form.evaluation_period_id || !form.contribution_category_id) {
        return false;
    }

    return (
        [
            form.campus_event_id,
            form.title,
            form.description,
            form.output_result,
            form.platform,
            form.competition_rank,
            form.activity_date,
            form.started_at,
            form.ended_at,
            form.membership_ended_at,
            form.role_in_activity,
            form.jobdesk,
            form.organizer,
            form.decree_number,
            form.location,
            form.evidence_url,
            form.achievement_level_id,
            form.achievement_type_id,
            form.field_of_achievement,
        ].some((val) => val.trim() !== '') || form.attachments.length > 0
    );
}

function handleOpenChange(nextOpen: boolean): void {
    if (nextOpen) {
        emit('update:open', true);

        return;
    }

    if (form.processing) {
        return;
    }

    if (hasAutoDraftableContent()) {
        submitForm(false, true);

        return;
    }

    emit('update:open', false);
}

function submitForm(submitNow: boolean, autoDraft = false): void {
    if (submitNow && formElement.value && !formElement.value.reportValidity()) {
        return;
    }

    form.submit_now = submitNow;
    form.auto_draft = !submitNow && autoDraft;

    const targetUrl =
        props.editingRow !== null
            ? ContributionActivityController.update(props.editingRow.id).url
            : ContributionActivityController.store().url;

    form.transform((data) => {
        const isOrg = formType.value === 'organization';
        const isAch =
            formType.value === 'achievement' ||
            Boolean(selectedCategory.value?.is_achievement);

        const payload: Record<string, unknown> = {
            evaluation_period_id: Number(data.evaluation_period_id),
            contribution_category_id: Number(data.contribution_category_id),
            organization_id: null,
            campus_event_id:
                supportsCampusEvent.value && data.campus_event_id
                    ? Number(data.campus_event_id)
                    : null,
            title: data.title || null,
            description:
                formType.value === 'participant_delegate' || isOrg
                    ? null
                    : data.description || null,
            output_result:
                formType.value === 'participant_delegate'
                    ? data.output_result || null
                    : null,
            platform:
                formType.value === 'digital_content'
                    ? data.platform || null
                    : null,
            competition_rank: isAch ? data.competition_rank || null : null,
            activity_date:
                formType.value === 'achievement' || isOrg
                    ? data.activity_date || null
                    : null,
            started_at:
                formType.value === 'participant_delegate' ||
                formType.value === 'committee' ||
                formType.value === 'digital_content'
                    ? data.started_at || null
                    : null,
            ended_at:
                formType.value === 'participant_delegate' ||
                formType.value === 'committee'
                    ? data.ended_at || null
                    : null,
            membership_ended_at: isOrg
                ? data.membership_ended_at || null
                : null,
            role_in_activity: isOrg ? data.role_in_activity || null : null,
            jobdesk:
                formType.value === 'committee' ? data.jobdesk || null : null,
            organizer:
                isOrg || supportsCampusEvent.value
                    ? data.organizer || null
                    : null,
            decree_number: isOrg ? data.decree_number || null : null,
            location:
                formType.value !== 'digital_content' && !isOrg
                    ? data.location || null
                    : null,
            evidence_url: data.evidence_url || null,
            achievement_level_id:
                isAch && data.achievement_level_id
                    ? Number(data.achievement_level_id)
                    : null,
            achievement_type_id:
                isAch && data.achievement_type_id
                    ? Number(data.achievement_type_id)
                    : null,
            field_of_achievement: isAch
                ? data.field_of_achievement || null
                : null,
            organization_chair_user_id: null,
            attachments: data.attachments,
            removed_attachment_ids: data.removed_attachment_ids,
            submit_now: data.submit_now,
            auto_draft: data.auto_draft,
        };

        return props.editingRow !== null
            ? { ...payload, _method: 'put' }
            : payload;
    }).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
        onError: (errors) => {
            if (autoDraft) {
                emit('update:open', false);

                return;
            }

            notifyFormValidationErrors(errors);
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? 'Ubah Laporan Kontribusi Kampus'
                            : 'Tambah Laporan Kontribusi Kampus'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Formulir menyesuaikan kategori kontribusi kampus yang Anda
                    pilih.
                </DialogDescription>
            </DialogHeader>

            <form
                ref="formElement"
                class="space-y-4 py-2"
                @submit.prevent="submitForm(false)"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <Label for="contrib-period"
                                >Periode Evaluasi *</Label
                            >
                            <Badge
                                v-if="isAutoAssignedPeriod"
                                variant="secondary"
                            >
                                Otomatis sesuai beasiswa
                            </Badge>
                        </div>
                        <div
                            v-if="isAutoAssignedPeriod"
                            id="contrib-period"
                            class="mt-1 rounded-lg border border-input bg-muted/50 px-3.5 py-2 text-sm font-medium text-foreground"
                        >
                            {{ autoAssignedPeriodLabel }}
                        </div>
                        <div
                            v-else-if="periodOptions.length === 0"
                            class="mt-1 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
                        >
                            Belum ada periode evaluasi aktif yang sesuai dengan
                            skema beasiswa Anda.
                        </div>
                        <Select
                            v-else
                            :model-value="form.evaluation_period_id"
                            @update:model-value="
                                setSelectField('evaluation_period_id', $event)
                            "
                        >
                            <SelectTrigger
                                id="contrib-period"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih periode" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in periodOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="form.errors.evaluation_period_id"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.evaluation_period_id }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <Label for="contrib-category"
                                >Kategori Kontribusi *</Label
                            >
                            <Badge
                                v-if="formType === 'committee'"
                                variant="secondary"
                            >
                                Live / Narsum / etc
                            </Badge>
                            <Badge
                                v-else-if="formType === 'digital_content'"
                                variant="secondary"
                            >
                                Lebih ke arah konten
                            </Badge>
                        </div>
                        <Select
                            :model-value="form.contribution_category_id"
                            @update:model-value="
                                setSelectField(
                                    'contribution_category_id',
                                    $event,
                                )
                            "
                        >
                            <SelectTrigger
                                id="contrib-category"
                                class="mt-1 bg-white dark:bg-input/30"
                            >
                                <SelectValue placeholder="Pilih kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in categoryOptions"
                                    :key="opt.value"
                                    :value="String(opt.value)"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="form.errors.contribution_category_id"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.contribution_category_id }}
                        </p>
                    </div>
                </div>

                <!-- 1 & 2. Kepesertaan / Delegasi & Kepanitiaan -->
                <template v-if="supportsCampusEvent">
                    <div v-if="campusEventOptions.length > 0">
                        <Label for="event-catalog-select">
                            Pilih Kegiatan Kampus (Seminar / Workshop / Delegasi
                            / Kepanitiaan)
                        </Label>
                        <SearchableSelect
                            :model-value="form.campus_event_id || '__manual__'"
                            :options="campusEventSelectOptions"
                            :pinned-option="manualCampusEventOption"
                            class="mt-1"
                            empty-text="Kegiatan tidak ditemukan. Pilih 'Isi Manual' di atas untuk mengisi manual."
                            placeholder="Pilih kegiatan atau isi manual"
                            search-placeholder="Cari nama kegiatan, jenis, atau lokasi..."
                            trigger-id="event-catalog-select"
                            @update:model-value="handleCampusEventSelect"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Pilih kegiatan resmi dari Kepala Kampus atau pilih
                            &ldquo;Isi Manual&rdquo; jika kegiatan belum
                            terdaftar.
                        </p>
                        <p
                            v-if="form.errors.campus_event_id"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.campus_event_id }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <Label for="event-title">
                                {{
                                    formType === 'committee'
                                        ? 'Nama Acara *'
                                        : 'Nama Kegiatan *'
                                }}
                            </Label>
                            <Badge
                                v-if="selectedCampusEvent"
                                variant="secondary"
                            >
                                {{ selectedCampusEvent.event_type_label }}
                            </Badge>
                        </div>
                        <Input
                            id="event-title"
                            v-model="form.title"
                            :class="[
                                'mt-1',
                                selectedCampusEvent
                                    ? 'bg-muted/50 text-foreground'
                                    : 'bg-white dark:bg-input/30',
                            ]"
                            :readonly="selectedCampusEvent !== undefined"
                            required
                        />
                        <p
                            v-if="selectedCampusEvent"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            Otomatis dari daftar kegiatan kampus. Pilih
                            &lsquo;Isi Manual&rsquo; di atas untuk mengetik nama
                            kegiatan lain.
                        </p>
                        <p
                            v-if="form.errors.title"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="event-started"
                                >Mulai (Datetime) *</Label
                            >
                            <Input
                                id="event-started"
                                v-model="form.started_at"
                                class="mt-1 bg-white dark:bg-input/30"
                                required
                                type="datetime-local"
                            />
                            <p
                                v-if="form.errors.started_at"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.started_at }}
                            </p>
                        </div>
                        <div>
                            <Label for="event-ended">Selesai (Datetime)</Label>
                            <Input
                                id="event-ended"
                                v-model="form.ended_at"
                                class="mt-1 bg-white dark:bg-input/30"
                                type="datetime-local"
                            />
                            <p
                                v-if="form.errors.ended_at"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.ended_at }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <Label for="event-location">
                            {{
                                formType === 'committee'
                                    ? 'Lokasi Acara *'
                                    : 'Lokasi Kegiatan *'
                            }}
                        </Label>
                        <Input
                            id="event-location"
                            v-model="form.location"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                        />
                        <p
                            v-if="form.errors.location"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.location }}
                        </p>
                    </div>

                    <div v-if="formType === 'participant_delegate'">
                        <Label for="pd-output">Output Kegiatan *</Label>
                        <textarea
                            id="pd-output"
                            v-model="form.output_result"
                            :class="[textareaClass, 'mt-1']"
                            required
                            rows="2"
                        />
                        <p
                            v-if="form.errors.output_result"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.output_result }}
                        </p>
                    </div>

                    <template v-else>
                        <div>
                            <Label for="com-description"
                                >Deskripsi Acara *</Label
                            >
                            <textarea
                                id="com-description"
                                v-model="form.description"
                                :class="[textareaClass, 'mt-1']"
                                required
                                rows="3"
                            />
                            <p
                                v-if="form.errors.description"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.description }}
                            </p>
                        </div>

                        <div>
                            <Label for="com-jobdesk">Jobdesk Acara *</Label>
                            <textarea
                                id="com-jobdesk"
                                v-model="form.jobdesk"
                                :class="[textareaClass, 'mt-1']"
                                required
                                rows="3"
                            />
                            <p
                                v-if="form.errors.jobdesk"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.jobdesk }}
                            </p>
                        </div>
                    </template>
                </template>

                <!-- 3. Prestasi -->
                <template v-else-if="formType === 'achievement'">
                    <div>
                        <Label for="ach-title">Nama Perlombaan *</Label>
                        <Input
                            id="ach-title"
                            v-model="form.title"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                        />
                        <p
                            v-if="form.errors.title"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="ach-date">Date *</Label>
                            <Input
                                id="ach-date"
                                v-model="form.activity_date"
                                class="mt-1 bg-white dark:bg-input/30"
                                required
                                type="date"
                            />
                            <p
                                v-if="form.errors.activity_date"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.activity_date }}
                            </p>
                        </div>
                        <div>
                            <Label for="ach-location">Lokasi Acara *</Label>
                            <Input
                                id="ach-location"
                                v-model="form.location"
                                class="mt-1 bg-white dark:bg-input/30"
                                required
                            />
                            <p
                                v-if="form.errors.location"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.location }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="ach-level">Tingkat Perlombaan *</Label>
                            <Select
                                :model-value="form.achievement_level_id"
                                @update:model-value="
                                    setSelectField(
                                        'achievement_level_id',
                                        $event,
                                    )
                                "
                            >
                                <SelectTrigger
                                    id="ach-level"
                                    class="mt-1 bg-white dark:bg-input/30"
                                >
                                    <SelectValue placeholder="Pilih tingkat" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in achievementLevelOptions"
                                        :key="opt.value"
                                        :value="String(opt.value)"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.achievement_level_id"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.achievement_level_id }}
                            </p>
                        </div>

                        <div>
                            <Label for="ach-rank">Juara *</Label>
                            <Input
                                id="ach-rank"
                                v-model="form.competition_rank"
                                class="mt-1 bg-white dark:bg-input/30"
                                placeholder="Contoh: Juara 1 / Harapan 1 / Finalis"
                                required
                            />
                            <p
                                v-if="form.errors.competition_rank"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.competition_rank }}
                            </p>
                        </div>

                        <div>
                            <Label for="ach-type"
                                >Kategori Pengakuan (Opsional)</Label
                            >
                            <Select
                                :model-value="form.achievement_type_id"
                                @update:model-value="
                                    setSelectField(
                                        'achievement_type_id',
                                        $event,
                                    )
                                "
                            >
                                <SelectTrigger
                                    id="ach-type"
                                    class="mt-1 bg-white dark:bg-input/30"
                                >
                                    <SelectValue
                                        placeholder="Pilih pengakuan"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in achievementTypeOptions"
                                        :key="opt.value"
                                        :value="String(opt.value)"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div>
                            <Label for="ach-field"
                                >Bidang Perlombaan (Opsional)</Label
                            >
                            <Input
                                id="ach-field"
                                v-model="form.field_of_achievement"
                                class="mt-1 bg-white dark:bg-input/30"
                                placeholder="Contoh: Teknologi Informasi"
                            />
                        </div>
                    </div>

                    <div>
                        <Label for="ach-description"
                            >Deskripsi Perlombaan *</Label
                        >
                        <textarea
                            id="ach-description"
                            v-model="form.description"
                            :class="[textareaClass, 'mt-1']"
                            required
                            rows="3"
                        />
                        <p
                            v-if="form.errors.description"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>
                </template>

                <!-- 4. Konten Digital -->
                <template v-else-if="formType === 'digital_content'">
                    <div>
                        <Label for="dc-title">Nama Konten *</Label>
                        <Input
                            id="dc-title"
                            v-model="form.title"
                            class="mt-1 bg-white dark:bg-input/30"
                            required
                        />
                        <p
                            v-if="form.errors.title"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="dc-started">Date Time *</Label>
                            <Input
                                id="dc-started"
                                v-model="form.started_at"
                                class="mt-1 bg-white dark:bg-input/30"
                                required
                                type="datetime-local"
                            />
                            <p
                                v-if="form.errors.started_at"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.started_at }}
                            </p>
                        </div>
                        <div>
                            <Label for="dc-platform">Platform Sosmed *</Label>
                            <Select
                                :model-value="form.platform"
                                @update:model-value="
                                    setSelectField('platform', $event)
                                "
                            >
                                <SelectTrigger
                                    id="dc-platform"
                                    class="mt-1 bg-white dark:bg-input/30"
                                >
                                    <SelectValue
                                        placeholder="Pilih platform sosmed"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in effectivePlatformOptions"
                                        :key="String(opt.value)"
                                        :value="String(opt.value)"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.platform"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.platform }}
                            </p>
                        </div>
                    </div>
                </template>

                <!-- 5. Keanggotaan Organisasi / Komunitas -->
                <template v-else-if="formType === 'organization'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="org-name">Nama Organisasi *</Label>
                            <Input
                                id="org-name"
                                v-model="form.organizer"
                                class="mt-1 bg-white dark:bg-input/30"
                                placeholder="Contoh: BEM Universitas / HIMA TI"
                                required
                            />
                            <p
                                v-if="form.errors.organizer"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.organizer }}
                            </p>
                        </div>

                        <div>
                            <Label for="org-decree">No. SK *</Label>
                            <Input
                                id="org-decree"
                                v-model="form.decree_number"
                                class="mt-1 bg-white dark:bg-input/30"
                                placeholder="Contoh: 012/SK/BEM-UBSI/2026"
                                required
                            />
                            <p
                                v-if="form.errors.decree_number"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.decree_number }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <Label for="org-role">Jabatan *</Label>
                        <Input
                            id="org-role"
                            v-model="form.role_in_activity"
                            class="mt-1 bg-white dark:bg-input/30"
                            placeholder="Contoh: Ketua Divisi / Sekretaris"
                            required
                        />
                        <p
                            v-if="form.errors.role_in_activity"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.role_in_activity }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="org-start">Mulai Masa Jabatan *</Label>
                            <Input
                                id="org-start"
                                v-model="form.activity_date"
                                class="mt-1 bg-white dark:bg-input/30"
                                required
                                type="date"
                            />
                            <p
                                v-if="form.errors.activity_date"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.activity_date }}
                            </p>
                        </div>
                        <div>
                            <Label for="org-end"
                                >Akhir Masa Jabatan (Opsional)</Label
                            >
                            <Input
                                id="org-end"
                                v-model="form.membership_ended_at"
                                class="mt-1 bg-white dark:bg-input/30"
                                type="date"
                            />
                            <p
                                v-if="form.errors.membership_ended_at"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ form.errors.membership_ended_at }}
                            </p>
                        </div>
                    </div>
                </template>

                <!-- Shared Lampiran & Link Pendukung -->
                <MultiImageUploader
                    v-model="form.attachments"
                    v-model:removed-ids="form.removed_attachment_ids"
                    :error="
                        firstIndexedFieldError(
                            'attachments',
                            form.errors,
                            serverErrors,
                        )
                    "
                    :existing="existingAttachments"
                    :label="
                        formType === 'achievement'
                            ? 'Dokumentasi Perlombaan (Multiple Image)'
                            : formType === 'digital_content'
                              ? 'Dokumentasi'
                              : formType === 'organization'
                                ? 'Lampiran (SK / Bukti Keanggotaan)'
                                : 'Dokumentasi Kegiatan (Multiple Image)'
                    "
                    :multiple="true"
                    input-id="contrib-attachments"
                />

                <div>
                    <Label for="contrib-url">
                        {{
                            formType === 'digital_content'
                                ? 'Link Publish *'
                                : 'Link Pendukung (Opsional)'
                        }}
                    </Label>
                    <Input
                        id="contrib-url"
                        v-model="form.evidence_url"
                        :required="formType === 'digital_content'"
                        class="mt-1 bg-white dark:bg-input/30"
                        placeholder="https://..."
                        type="url"
                    />
                    <p
                        v-if="form.errors.evidence_url"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.evidence_url }}
                    </p>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        :disabled="form.processing"
                        type="button"
                        variant="outline"
                        @click="handleOpenChange(false)"
                    >
                        Batal
                    </Button>
                    <Button
                        :disabled="form.processing"
                        type="submit"
                        variant="secondary"
                    >
                        Simpan Draft
                    </Button>
                    <Button
                        :disabled="form.processing"
                        type="button"
                        @click="submitForm(true)"
                    >
                        Simpan &amp; Ajukan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
