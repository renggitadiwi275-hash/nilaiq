<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Data Tim Pengembang NILAIQ sesuai identitas asli anggota.
 * Hanya menambahkan anggota yang belum ada (berdasarkan NIM) dan melengkapi
 * foto yang kosong; perubahan yang dibuat admin tidak ditimpa.
 */
class TeamSeeder extends Seeder
{
    public const MEMBERS = [
        [
            'name' => 'Renggita Diwi Rahmanda',
            'nim' => '2524119',
            'photo' => 'renggita-diwi-rahmanda.jpg',
            'sort_order' => 1,
            'responsibility' => "Perancangan UI/UX aplikasi.\nPenyusunan desain antarmuka.\nPenentuan alur dan pengalaman pengguna.\nPerancangan tampilan dashboard dan komponen visual.\nEvaluasi tampilan dan kenyamanan penggunaan.",
        ],
        [
            'name' => 'Zahra Julianti',
            'nim' => '2524139',
            'photo' => 'zahra-julianti.jpg',
            'sort_order' => 2,
            'responsibility' => "Perancangan dan pengelolaan database.\nPengembangan backend dan integrasi Laravel.\nImplementasi autentikasi dan hak akses.\nImplementasi fitur pengelolaan data dan penilaian.\nPengujian fungsionalitas aplikasi.",
        ],
    ];

    public function run(): void
    {
        foreach (self::MEMBERS as $data) {
            $member = TeamMember::firstOrNew(['nim' => $data['nim']]);

            if (! $member->exists) {
                $member->fill([
                    'name' => $data['name'],
                    'responsibility' => $data['responsibility'],
                    'sort_order' => $data['sort_order'],
                ]);
            }

            if (! $member->photo_path || ! File::exists(public_path('uploads/'.$member->photo_path))) {
                $source = database_path('seeders/assets/team/'.$data['photo']);
                if (File::exists($source)) {
                    File::ensureDirectoryExists(public_path('uploads/team'));
                    File::copy($source, public_path('uploads/team/'.$data['photo']));
                    $member->photo_path = 'team/'.$data['photo'];
                }
            }

            $member->save();
            $this->command?->info('Tim Pengembang: '.$member->name.' ('.$member->nim.')'.($member->wasRecentlyCreated ? ' ditambahkan' : ' sudah ada'));
        }
    }
}
