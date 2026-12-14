<script lang="ts" setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { Layers, Plus, Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import ContributionTargetController from '@/actions/App/Http/Controllers/ContributionTargetController';
import { Badge } from '@/components/ui/badge';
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
import type { ContributionTargetCategoryOption } from '@/types/monev';
import type { FieldOption } from '@/types/resource';

interface TargetItemDraft {
    key: string;
    contribution_category_id: string;
    target_value: string;
    unit: string;
    is_mandatory: boolean;
    notes: string;
}

const props = defineProps<{
    open: boolean;
    periodOptions: FieldOption[];
    categoryOptions: ContributionTargetCategoryOption[];
    existingTargetsByPeriod: Record<string, number[]>;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const textareaClass =
    'flex min-h-20 w-full rounded-lg border border-input bg-white px-4 py-2.5 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30';

const page = usePage();
const serverErrors = computed(
    () => (page.props.errors ?? {}) as Record<string, string | undefined>,
);

let draftSeq = 0;

function defaultUnitForCategory(categoryId: string): string {
    const found = props.categoryOptions.find(
        (cat) => String(cat.value) === categoryId,
    );

    return found?.code === 'DIGITAL_CONTENT' ? 'konten' : 'kegiatan';
}

function makeTargetDraft(categoryId = ''): TargetItemDraft {
    draftSeq++;

    return {
        key: `target-${Date.now()}-${draftSeq}`,
        contribution_category_id: categoryId,
        target_value: '1',
        unit:
            categoryId !== '' ? defaultUnitForCategory(categoryId) : 'kegiatan',
        is_mandatory: true,
        notes: '',
    };
}

const form = useForm({
    evaluation_period_id: '',
    targets: [makeTargetDraft()] as TargetItemDraft[],
});

const existingCategoryIdsForPeriod = computed<Set<number>>(() => {
    const list = props.existingTargetsByPeriod[form.evaluation_period_id] ?? [];

    return new Set(list);
});

const selectedCategoryIdsInDraft = computed<Set<number>>(() => {
    const ids = new Set<number>();

    for (const item of form.targets) {
        if (item.contribution_category_id !== '') {
            ids.add(Number(item.contribution_category_id));
        }
    }

    return ids;
});

const remainingCategories = computed<ContributionTargetCategoryOption[]>(() =>
    props.categoryOptions.filter(
        (cat) =>
            !existingCategoryIdsForPeriod.value.has(cat.value) &&
            !selectedCategoryIdsInDraft.value.has(cat.value),
    ),
);

function isCategoryDisabled(
    categoryId: number,
    currentRowIndex: number,
): boolean {
    if (existingCategoryIdsForPeriod.value.has(categoryId)) {
        return true;
    }

    return form.targets.some(
        (item, idx) =>
            idx !== currentRowIndex &&
            item.contribution_category_id === String(categoryId),
    );
}

function categoryStatusSuffix(
    categoryId: number,
    currentRowIndex: number,
): string {
    if (existingCategoryIdsForPeriod.value.has(categoryId)) {
        return ' (Sudah ada)';
    }

    const usedInOtherRow = form.targets.some(
        (item, idx) =>
            idx !== currentRowIndex &&
            item.contribution_category_id === String(categoryId),
    );

    return usedInOtherRow ? ' (Dipilih di baris lain)' : '';
}

function resetFormForPeriod(periodId: string): void {
    form.evaluation_period_id = periodId;

    const existingSet = new Set(props.existingTargetsByPeriod[periodId] ?? []);
    const firstUnused = props.categoryOptions.find(
        (cat) => !existingSet.has(cat.value),
    );

    form.targets = [
        makeTargetDraft(
            firstUnused !== undefined ? String(firstUnused.value) : '',
        ),
    ];
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.clearErrors();
        const defaultPeriod =
            props.periodOptions[0] !== undefined
                ? String(props.periodOptions[0].value)
                : '';
        resetFormForPeriod(defaultPeriod);
    },
);

function onPeriodChange(value: string): void {
    form.clearErrors();
    form.evaluation_period_id = value;

    const existingSet = new Set(props.existingTargetsByPeriod[value] ?? []);

    for (const item of form.targets) {
        if (
            item.contribution_category_id !== '' &&
            existingSet.has(Number(item.contribution_category_id))
        ) {
            item.contribution_category_id = '';
        }
    }
}

function onCategoryChange(index: number, value: string): void {
    const item = form.targets[index];

    if (item === undefined) {
        return;
    }

    item.contribution_category_id = value;

    if (
        item.unit === '' ||
        item.unit === 'kegiatan' ||
        item.unit === 'konten'
    ) {
        item.unit = defaultUnitForCategory(value);
    }
}

function addTargetRow(): void {
    const nextCategory = remainingCategories.value[0];
    form.targets.push(
        makeTargetDraft(
            nextCategory !== undefined ? String(nextCategory.value) : '',
        ),
    );
}

function addAllRemainingCategories(): void {
    const unused = remainingCategories.value;

    if (unused.length === 0) {
        return;
    }

    const queue = [...unused];

    if (
        form.targets.length === 1 &&
        form.targets[0] !== undefined &&
        form.targets[0].contribution_category_id === ''
    ) {
        const first = queue.shift();

        if (first !== undefined) {
            onCategoryChange(0, String(first.value));
        }
    }

    for (const cat of queue) {
        form.targets.push(makeTargetDraft(String(cat.value)));
    }
}

function removeTargetRow(index: number): void {
    if (form.targets.length <= 1) {
        return;
    }

    form.targets.splice(index, 1);
}

function submitBatch(): void {
    form.transform((data) => ({
        evaluation_period_id:
            data.evaluation_period_id !== ''
                ? Number(data.evaluation_period_id)
                : null,
        targets: data.targets.map((item) => ({
            contribution_category_id:
                item.contribution_category_id !== ''
                    ? Number(item.contribution_category_id)
                    : null,
            target_value:
                item.target_value !== '' ? Number(item.target_value) : null,
            unit: item.unit,
            is_mandatory: item.is_mandatory,
            notes: item.notes !== '' ? item.notes : null,
        })),
    })).post(ContributionTargetController.store().url, {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl"
        >
            <DialogHeader
                class="shrink-0 border-b border-border px-5 py-4 pr-12 sm:px-6"
            >
                <DialogTitle>Tambah Target Kontribusi</DialogTitle>
                <DialogDescription>
                    Pilih periode evaluasi lalu tambahkan satu atau beberapa
                    kategori target kontribusi sekaligus.
                </DialogDescription>
            </DialogHeader>

            <form
                id="contribution-target-batch-form"
                class="min-w-0 flex-1 space-y-5 overflow-x-hidden overflow-y-auto px-5 py-4 sm:px-6"
                @submit.prevent="submitBatch"
            >
                <div class="space-y-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Label for="batch-period-select">
                            Periode Evaluasi
                            <span class="text-destructive">*</span>
                        </Label>
                        <Badge
                            v-if="form.evaluation_period_id !== ''"
                            variant="secondary"
                        >
                            {{ remainingCategories.length }} kategori tersedia
                        </Badge>
                    </div>
                    <Select
                        :model-value="form.evaluation_period_id"
                        @update:model-value="
                            (val) => onPeriodChange(String(val ?? ''))
                        "
                    >
                        <SelectTrigger
                            id="batch-period-select"
                            class="bg-white dark:bg-input/30"
                        >
                            <SelectValue
                                placeholder="Pilih periode evaluasi…"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="opt in periodOptions"
                                :key="String(opt.value)"
                                :value="String(opt.value)"
                            >
                                {{ opt.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="serverErrors.evaluation_period_id"
                        class="text-xs text-destructive"
                    >
                        {{ serverErrors.evaluation_period_id }}
                    </p>
                </div>

                <div class="space-y-3 border-t pt-4">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-sm font-semibold">
                            Daftar Target ({{ form.targets.length }})
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                :disabled="remainingCategories.length === 0"
                                size="sm"
                                type="button"
                                variant="outline"
                                @click="addAllRemainingCategories"
                            >
                                <Layers class="size-3.5" />
                                Tambah Semua Tersisa ({{
                                    remainingCategories.length
                                }})
                            </Button>
                            <Button
                                size="sm"
                                type="button"
                                variant="outline"
                                @click="addTargetRow"
                            >
                                <Plus class="size-3.5" />
                                Tambah Target
                            </Button>
                        </div>
                    </div>

                    <p
                        v-if="serverErrors.targets"
                        class="text-xs text-destructive"
                    >
                        {{ serverErrors.targets }}
                    </p>

                    <div
                        v-for="(item, index) in form.targets"
                        :key="item.key"
                        class="space-y-4 rounded-lg border bg-muted/20 p-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium">
                                Target #{{ index + 1 }}
                            </span>
                            <Button
                                v-if="form.targets.length > 1"
                                aria-label="Hapus baris target"
                                size="sm"
                                type="button"
                                variant="ghost"
                                @click="removeTargetRow(index)"
                            >
                                <Trash2 class="size-4 text-destructive" />
                            </Button>
                        </div>

                        <div class="space-y-1.5">
                            <Label :for="`batch-cat-${index}`">
                                Kategori Kontribusi
                                <span class="text-destructive">*</span>
                            </Label>
                            <Select
                                :model-value="item.contribution_category_id"
                                @update:model-value="
                                    (val) =>
                                        onCategoryChange(
                                            index,
                                            String(val ?? ''),
                                        )
                                "
                            >
                                <SelectTrigger
                                    :id="`batch-cat-${index}`"
                                    class="bg-white dark:bg-input/30"
                                >
                                    <SelectValue
                                        placeholder="Pilih kategori kontribusi…"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="cat in categoryOptions"
                                        :key="cat.value"
                                        :disabled="
                                            isCategoryDisabled(cat.value, index)
                                        "
                                        :value="String(cat.value)"
                                    >
                                        {{ cat.label
                                        }}{{
                                            categoryStatusSuffix(
                                                cat.value,
                                                index,
                                            )
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="
                                    serverErrors[
                                        `targets.${index}.contribution_category_id`
                                    ]
                                "
                                class="text-xs text-destructive"
                            >
                                {{
                                    serverErrors[
                                        `targets.${index}.contribution_category_id`
                                    ]
                                }}
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 [&>*]:min-w-0">
                            <div class="space-y-1.5">
                                <Label :for="`batch-value-${index}`">
                                    Nilai Target Minimum
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    :id="`batch-value-${index}`"
                                    v-model="item.target_value"
                                    class="bg-white dark:bg-input/30"
                                    max="100"
                                    min="1"
                                    placeholder="Contoh: 4"
                                    type="number"
                                />
                                <p
                                    v-if="
                                        serverErrors[
                                            `targets.${index}.target_value`
                                        ]
                                    "
                                    class="text-xs text-destructive"
                                >
                                    {{
                                        serverErrors[
                                            `targets.${index}.target_value`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <Label :for="`batch-unit-${index}`">
                                    Satuan
                                    <span class="text-destructive">*</span>
                                </Label>
                                <Input
                                    :id="`batch-unit-${index}`"
                                    v-model="item.unit"
                                    class="bg-white dark:bg-input/30"
                                    maxlength="40"
                                    placeholder="kegiatan / konten"
                                    type="text"
                                />
                                <p
                                    v-if="serverErrors[`targets.${index}.unit`]"
                                    class="text-xs text-destructive"
                                >
                                    {{ serverErrors[`targets.${index}.unit`] }}
                                </p>
                            </div>
                        </div>

                        <label
                            :for="`batch-mandatory-${index}`"
                            class="flex cursor-pointer items-center gap-2.5 text-sm font-medium"
                        >
                            <Checkbox
                                :id="`batch-mandatory-${index}`"
                                :model-value="item.is_mandatory"
                                @update:model-value="
                                    (checked: boolean | 'indeterminate') => {
                                        item.is_mandatory = checked === true;
                                    }
                                "
                            />
                            <span>Wajib Dipenuhi untuk Status Patuh</span>
                        </label>

                        <div class="space-y-1.5">
                            <Label :for="`batch-notes-${index}`">Catatan</Label>
                            <textarea
                                :id="`batch-notes-${index}`"
                                v-model="item.notes"
                                :class="textareaClass"
                                placeholder="Keterangan tambahan target (opsional)…"
                                rows="2"
                            />
                            <p
                                v-if="serverErrors[`targets.${index}.notes`]"
                                class="text-xs text-destructive"
                            >
                                {{ serverErrors[`targets.${index}.notes`] }}
                            </p>
                        </div>
                    </div>
                </div>
            </form>

            <DialogFooter
                class="shrink-0 border-t border-border bg-muted/20 px-5 py-3.5 sm:px-6"
            >
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    Batal
                </Button>
                <Button
                    :disabled="form.processing || form.targets.length === 0"
                    form="contribution-target-batch-form"
                    type="submit"
                >
                    Simpan {{ form.targets.length }} Target
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
