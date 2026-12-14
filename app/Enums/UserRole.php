<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum UserRole: string {
    case SuperAdmin = 'super_admin';
    case CampusHead = 'campus_head';
    case ScholarshipStaff = 'scholarship_staff';
    case AcademicStaff = 'academic_staff';
    case InternshipPic = 'internship_pic';
    case OrganizationChair = 'organization_chair';
    case Student = 'student';

    public function label(): string {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::CampusHead => 'Kepala Kampus',
            self::ScholarshipStaff => 'Tim Beasiswa',
            self::AcademicStaff => 'Tim Akademik',
            self::InternshipPic => 'Mentor Magang',
            self::OrganizationChair => 'Ketua Organisasi / HIMA',
            self::Student => 'Mahasiswa / Awardee',
        };
    }

    public function color(): string {
        return match ($this) {
            self::SuperAdmin => 'rose',
            self::CampusHead => 'indigo',
            self::ScholarshipStaff => 'teal',
            self::AcademicStaff => 'sky',
            self::InternshipPic => 'amber',
            self::OrganizationChair => 'violet',
            self::Student => 'emerald',
        };
    }

    public function description(): string {
        return match ($this) {
            self::SuperAdmin => 'Akses penuh seluruh sistem: pengguna & peran, master kampus, seluruh pengelolaan magang, audit log, kebijakan beasiswa, kontribusi, dan evaluasi.',
            self::CampusHead => 'Fokus pada pengelolaan beasiswa, kontribusi kampus, prestasi/organisasi, periode & target, serta keputusan evaluasi semester.',
            self::ScholarshipStaff => 'Mengelola operasional beasiswa harian, verifikasi kontribusi, monitoring target, dan penyiapan evaluasi.',
            self::AcademicStaff => 'Mereview keputusan kelanjutan beasiswa dan memantau data akademik SIAKAD.',
            self::InternshipPic => 'Membimbing peserta magang, menyetujui/mereview logbook magang, dan memberikan nilai evaluasi bulanan.',
            self::OrganizationChair => 'Akun khusus pengurus organisasi/HIMA untuk memvalidasi portofolio acara anggota.',
            self::Student => 'Awardee yang melaporkan kontribusi kampus, portofolio organisasi, dan logbook magang.',
        };
    }

    /**
     * Select options (value/label) for form fields.
     *
     * @return list<array{value: string, label: string, color: string, description: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'color' => $role->color(),
                'description' => $role->description(),
            ],
            self::cases(),
        );
    }
}
