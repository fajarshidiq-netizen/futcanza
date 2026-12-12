<?php

namespace Database\Seeders;

use App\Models\JamOperasional;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Tarif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Akun Admin & Pemilik
        Pengguna::updateOrCreate(
            ['email' => 'admin@futcanza.test'],
            [
                'nama' => 'Admin Telaga Futsal',
                'kata_sandi_hash' => $password,
                'peran' => 'admin',
                'status_akun' => 'aktif',
            ]
        );

        Pengguna::updateOrCreate(
            ['email' => 'pemilik@futcanza.test'],
            [
                'nama' => 'Pemilik Telaga Futsal',
                'kata_sandi_hash' => $password,
                'peran' => 'pemilik',
                'status_akun' => 'aktif',
            ]
        );

        // 2. Akun Pelanggan
        $daftarPelanggan = [
            [
                'nama' => 'Budi Santoso',
                'email' => 'budi@futcanza.test',
                'telepon' => '081234567890',
            ],
            [
                'nama' => 'Siti Aminah',
                'email' => 'siti@futcanza.test',
                'telepon' => '081298765432',
            ],
            [
                'nama' => 'Andi Pratama',
                'email' => 'andi@futcanza.test',
                'telepon' => '081355551234',
            ],
        ];

        foreach ($daftarPelanggan as $data) {
            $pengguna = Pengguna::updateOrCreate(
                ['email' => $data['email']],
                [
                    'nama' => $data['nama'],
                    'kata_sandi_hash' => $password,
                    'peran' => 'pelanggan',
                    'status_akun' => 'aktif',
                ]
            );

            Pelanggan::updateOrCreate(
                ['id_pengguna' => $pengguna->id_pengguna],
                [
                    'nama_pelanggan' => $data['nama'],
                    'nomor_telepon' => $data['telepon'],
                    'jumlah_tidak_hadir' => 0,
                    'sering_tidak_hadir' => false,
                ]
            );
        }

        // Pelanggan tanpa akun (contoh tamu telepon/datang langsung)
        Pelanggan::firstOrCreate(
            ['nomor_telepon' => '085611112222', 'id_pengguna' => null],
            [
                'nama_pelanggan' => 'Rudi Hartono (Walk-In)',
                'jumlah_tidak_hadir' => 0,
                'sering_tidak_hadir' => false,
                'catatan' => 'Pelanggan langganan via telepon',
            ]
        );

        // 3. Lapangan + Jam Operasional + Tarif
        $daftarLapangan = [
            [
                'nama_lapangan' => 'Lapangan A - Sintetis',
                'deskripsi' => 'Lapangan rumput sintetis standar nasional dengan pencahayaan LED terang dan jaring pengaman penuh.',
                'status' => 'aktif',
                'tarif_biasa' => 100000,
                'tarif_sibuk' => 150000,
            ],
            [
                'nama_lapangan' => 'Lapangan B - Vinyl',
                'deskripsi' => 'Lapangan lantai vinyl empuk anti-selip, nyaman untuk pertandingan cepat dan turnamen.',
                'status' => 'aktif',
                'tarif_biasa' => 90000,
                'tarif_sibuk' => 135000,
            ],
            [
                'nama_lapangan' => 'Lapangan C - Interlock',
                'deskripsi' => 'Lapangan interlock indoor dengan sirkulasi udara baik dan area tunggu penonton.',
                'status' => 'aktif',
                'tarif_biasa' => 85000,
                'tarif_sibuk' => 125000,
            ],
        ];

        $semuaHari = array_keys(JamOperasional::DAFTAR_HARI);

        foreach ($daftarLapangan as $item) {
            $lapangan = Lapangan::updateOrCreate(
                ['nama_lapangan' => $item['nama_lapangan']],
                [
                    'deskripsi' => $item['deskripsi'],
                    'status' => $item['status'],
                ]
            );

            foreach ($semuaHari as $hari) {
                JamOperasional::updateOrCreate(
                    [
                        'id_lapangan' => $lapangan->id_lapangan,
                        'hari' => $hari,
                    ],
                    [
                        'jam_buka' => '08:00:00',
                        'jam_tutup' => '23:00:00',
                    ]
                );
            }

            if ($lapangan->tarif()->count() === 0) {
                Tarif::create([
                    'id_lapangan' => $lapangan->id_lapangan,
                    'kategori_jam' => 'biasa',
                    'jam_mulai' => '08:00:00',
                    'jam_selesai' => '17:00:00',
                    'tarif_per_jam' => $item['tarif_biasa'],
                ]);

                Tarif::create([
                    'id_lapangan' => $lapangan->id_lapangan,
                    'kategori_jam' => 'sibuk',
                    'jam_mulai' => '17:00:00',
                    'jam_selesai' => '23:00:00',
                    'tarif_per_jam' => $item['tarif_sibuk'],
                ]);
            }
        }

        // 4. Pengaturan awal (parameter rancangan)
        $pengaturanAwal = [
            'persentase_dp' => '30',
            'batas_waktu_bayar_menit' => '120',
            'batas_ajukan_perubahan_jam' => '24',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama_rekening' => 'Telaga Futsal Yogyakarta',
        ];

        foreach ($pengaturanAwal as $kunci => $nilai) {
            Pengaturan::updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => $nilai]
            );
        }
    }
}
