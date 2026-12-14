<script lang="ts" setup>
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Award,
    Briefcase,
    GraduationCap,
    Sparkles,
} from '@lucide/vue';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { StudentDetailPayload } from '@/types/monev';
import type { ResourceRow } from '@/types/resource';

defineProps<{
    item: ResourceRow;
    detail: StudentDetailPayload;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Daftar Awardee', href: StudentController.index().url },
            { title: 'Detail Awardee' },
        ],
    },
});
</script>

<template>
    <div class="flex flex-col gap-6 px-4 pb-6 md:px-6">
        <div class="flex items-center justify-between">
            <Button as-child size="sm" variant="ghost">
                <Link :href="StudentController.index().url">
                    <ArrowLeft class="size-4" /> Kembali ke Daftar Awardee
                </Link>
            </Button>
        </div>

        <Card>
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle class="text-xl">{{ item.name }}</CardTitle>
                        <p class="mt-1 text-sm text-muted-foreground">
                            NIM {{ item.nim }} &middot;
                            {{ item.study_program }} &middot;
                            {{ item.campus_name }} &middot; Angkatan
                            {{ item.entry_year }}
                        </p>
                    </div>
                    <Badge variant="secondary">{{ item.status_label }}</Badge>
                </div>
            </CardHeader>
        </Card>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <GraduationCap class="size-4.5 text-primary" />
                        Riwayat Akademik (Read-Only SIAKAD)
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="detail.academicRecords.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada data akademik tersinkron.
                    </p>
                    <div v-else class="space-y-2.5">
                        <div
                            v-for="rec in detail.academicRecords"
                            :key="rec.id"
                            class="rounded-lg border border-border p-3 text-sm"
                        >
                            <div
                                class="flex items-center justify-between font-medium"
                            >
                                <span>{{ rec.period }}</span>
                                <span
                                    >IPS {{ rec.ips }} / IPK {{ rec.ipk }}</span
                                >
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Sumber: {{ rec.source }} &middot; Sinkron:
                                {{ rec.synced_at }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Award class="size-4.5 text-primary" />
                        Histori Beasiswa & Evaluasi Semester
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="sch in detail.scholarships"
                        :key="sch.id"
                        class="flex items-center justify-between rounded-lg border border-border p-3 text-sm"
                    >
                        <div>
                            <p class="font-medium">{{ sch.scholarship }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ sch.started_at }} s.d.
                                {{ sch.ended_at ?? 'Sekarang' }}
                            </p>
                        </div>
                        <Badge variant="outline">{{ sch.status }}</Badge>
                    </div>
                    <div
                        v-for="sum in detail.summaries"
                        :key="sum.id"
                        class="flex items-center justify-between rounded-lg border border-border bg-muted/20 p-3 text-sm"
                    >
                        <div>
                            <p class="font-medium">{{ sum.period }}</p>
                            <p class="text-xs text-muted-foreground">
                                Skor Total: {{ sum.total_score }}
                            </p>
                        </div>
                        <Badge variant="secondary">{{ sum.compliance }}</Badge>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Sparkles class="size-4.5 text-primary" />
                        Kontribusi Kampus
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="detail.contributions.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada laporan kontribusi.
                    </p>
                    <div v-else class="space-y-2">
                        <div
                            v-for="act in detail.contributions"
                            :key="act.id"
                            class="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-sm"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium">
                                    {{ act.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ act.category }} &middot;
                                    {{ act.activity_date }}
                                </p>
                            </div>
                            <Badge variant="outline">{{ act.status }}</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Briefcase class="size-4.5 text-primary" />
                        Penempatan Magang
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="detail.internships.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada penempatan magang.
                    </p>
                    <div v-else class="space-y-2">
                        <div
                            v-for="intern in detail.internships"
                            :key="intern.id"
                            class="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-sm"
                        >
                            <div>
                                <p class="font-medium">{{ intern.partner }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ intern.program }} &middot; PIC:
                                    {{ intern.pic }}
                                </p>
                            </div>
                            <Badge variant="outline">{{ intern.status }}</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
