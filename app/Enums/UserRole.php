<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case KepalaSekolah = 'kepala_sekolah';
    case Kurikulum = 'kurikulum';
    case Guru = 'guru';
    case WaliKelas = 'wali_kelas';
    case Bk = 'bk';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::KepalaSekolah => 'Kepala Sekolah',
            self::Kurikulum => 'Kurikulum',
            self::Guru => 'Guru',
            self::WaliKelas => 'Wali Kelas',
            self::Bk => 'Guru BK',
            self::Siswa => 'Siswa',
        };
    }
}
