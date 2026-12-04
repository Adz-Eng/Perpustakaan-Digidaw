<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = DB::table('roles')->pluck('id', 'role');

        $users = [
            [
                'nama'   => 'Administrator',
                'email'  => 'admin@perpustakaan.test',
                'role_id' => $roles['Admin'],
            ],
            [
                'nama'   => 'Petugas Perpustakaan',
                'email'  => 'petugas@perpustakaan.test',
                'role_id' => $roles['Petugas'],
            ],
            [
                'nama'   => 'Anggota Contoh',
                'email'  => 'anggota@perpustakaan.test',
                'role_id' => $roles['Anggota'],
            ],
        ];

        foreach ($users as $u) {
            DB::table('users')->updateOrInsert(
                ['email' => $u['email']],
                [
                    'nama'       => $u['nama'],
                    'password'   => Hash::make('password123'),
                    'status'     => 'Aktif',
                    'role_id'    => $u['role_id'],
                    'last_login' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Data member untuk akun Anggota (tabel members wajib terhubung ke users)
        $anggotaId = DB::table('users')->where('email', 'anggota@perpustakaan.test')->value('id');

        DB::table('members')->updateOrInsert(
            ['user_id' => $anggotaId],
            [
                'no_kartu_member' => 'MBR0000001',
                'limit_pinjam'    => 3,
                'jenis_kelamin'   => 'L',
                'alamat'          => 'Jl. Contoh No. 1',
                'no_telepon'      => '081234567890',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]
        );
    }
}