<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Document;
use App\Models\FieldSupervisor;
use App\Models\Registration;
use App\Models\RegistrationInstitution;
use App\Models\RegistrationParticipant;
use App\Models\ReplyLetter;
use App\Models\SlotQuota;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 0. Pastikan file PDF dummy valid tersedia di storage/app/public agar tombol Lihat/Unduh PDF tidak 404
        $this->ensureDummyPdfExists(
            'documents/demo_surat_pengantar.pdf',
            'SURAT PENGANTAR RESMI (DEMO) - PORMA DISKOMINFO GARUT'
        );
        $this->ensureDummyPdfExists(
            'reply_letters/demo_surat_balasan.pdf',
            'SURAT BALASAN PENERIMAAN RESMI (DEMO) - DISKOMINFO GARUT'
        );
        $this->ensureDummyPdfExists(
            'reply_letters/demo_surat_penolakan.pdf',
            'SURAT PEMBERITAHUAN PENOLAKAN (DEMO) - DISKOMINFO GARUT'
        );

        // 1. Akun Admin Kepegawaian Diskominfo
        $admin = User::firstOrCreate(
            ['email_hash' => User::hashEmail('admin@garutkab.go.id')],
            [
                'email' => 'admin@garutkab.go.id',
                'name' => 'Admin Kepegawaian Diskominfo',
                'phone' => '081234567890',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. Akun Demo Google SSO (Empty State — Belum Memiliki Pengajuan, siap uji Form Pengajuan Baru)
        User::firstOrCreate(
            ['email_hash' => User::hashEmail('google_user@gmail.com')],
            [
                'email' => 'google_user@gmail.com',
                'name' => 'Pengguna Google (Demo)',
                'google_id' => '1098237498127391',
                'phone' => '081200001111',
                'password' => null,
                'role' => 'pendaftar',
                'email_verified_at' => now(),
            ]
        );

        // 3. Data Master Bidang Diskominfo Garut & Variasi Kapasitas Kuota
        //    - Aptika       : Kuota longgar (25 total, 15 terpakai -> sisa 10)
        //    - IKP          : Kuota HAMPIR PENUH (8 total, 7 terpakai -> sisa 1, cocok uji individu vs kelompok)
        //    - Statistik    : Kuota PENUH 100% (6 total, 6 terpakai -> sisa 0, cocok uji proteksi over-quota)
        //    - Infrastruktur: Kuota tersedia (15 total, 6 terpakai -> sisa 9)
        $departmentsData = [
            [
                'name' => 'Bidang Aplikasi Informatika (Aptika)',
                'description' => 'Pengembangan perangkat lunak, integrasi sistem informasi, pengelolaan portal web, dan infrastruktur aplikasi daerah.',
                'quota' => 25,
                'supervisors' => [
                    [
                        'name' => 'Anry Sutrisno, S.Pd., M.Si',
                        'position' => 'Kepala Bidang Aplikasi & Informatika',
                        'phone' => '081221100101',
                    ],
                    [
                        'name' => 'Deden Ferry Martin, S.IP',
                        'position' => 'Sub Koordinator Pengelolaan Aplikasi Informatika',
                        'phone' => '081221100102',
                    ],
                    [
                        'name' => 'Rifki, S.Kom',
                        'position' => 'Programmer & Analis Sistem',
                        'phone' => '081221100103',
                    ],
                ],
            ],
            [
                'name' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'description' => 'Pengelolaan kehumasan, jurnalistik digital, penyebaran informasi publik, dan multimedia pemkab Garut.',
                'quota' => 8,
                'supervisors' => [
                    [
                        'name' => 'Herman, S.KOM',
                        'position' => 'Kepala Bidang Informasi Komunikasi Publik',
                        'phone' => '081221100201',
                    ],
                    [
                        'name' => 'Rina Marlina, S.I.Kom',
                        'position' => 'Pranata Humas Ahli Muda',
                        'phone' => '081221100202',
                    ],
                ],
            ],
            [
                'name' => 'Bidang Statistik & Persandian',
                'description' => 'Pengelolaan data statistik sektoral, tata kelola data terpadu (Satu Data Garut), dan keamanan persandian.',
                'quota' => 6,
                'supervisors' => [
                    [
                        'name' => 'Efita Fitri Irianti, SP., M.EC.DEV',
                        'position' => 'Kabid Penyelenggaraan Statistik Sektoral',
                        'phone' => '081221100301',
                    ],
                    [
                        'name' => 'Dedi Supriadi, S.Stat',
                        'position' => 'Statistisi Ahli Muda',
                        'phone' => '081221100302',
                    ],
                ],
            ],
            [
                'name' => 'Bidang Infrastruktur Telematika & E-Government',
                'description' => 'Jaringan intra pemerintah, server room, internet publik, IoT, dan infrastruktur SPBE.',
                'quota' => 15,
                'supervisors' => [
                    [
                        'name' => 'Ahmad Hasyim, S.T., MT',
                        'position' => 'Kabid Infrastruktur Telematika & Persandian',
                        'phone' => '081221100401',
                    ],
                    [
                        'name' => 'Yogi Permana, S.T',
                        'position' => 'Pengelola Jaringan & Server SPBE',
                        'phone' => '081221100402',
                    ],
                ],
            ],
        ];

        $period = QuotaService::getActivePeriod();
        $createdDepts = [];

        foreach ($departmentsData as $deptData) {
            $dept = Department::firstOrCreate(
                ['name' => $deptData['name']],
                ['description' => $deptData['description']]
            );

            SlotQuota::updateOrCreate(
                [
                    'department_id' => $dept->id,
                    'period' => $period,
                ],
                [
                    'quota_total' => $deptData['quota'],
                ]
            );

            foreach ($deptData['supervisors'] as $supData) {
                FieldSupervisor::firstOrCreate(
                    [
                        'department_id' => $dept->id,
                        'name' => $supData['name'],
                    ],
                    [
                        'position' => $supData['position'],
                        'phone' => $supData['phone'],
                    ]
                );
            }

            $createdDepts[$deptData['name']] = $dept;
        }

        // 4. Data Dummy Registrasi Komprehensif untuk Semua Skenario Pengujian
        $dummyRegistrations = [
            // =========================================================================
            // A. APPROVED — BIDANG APTIKA (Total 15 Peserta / Kuota 25 -> Sisa 10)
            // =========================================================================

            // A1. Akun Demo Pendaftar Utama (Mahasiswa KP, Individu, Sedang Berjalan, Lengkap)
            [
                'user_name' => 'Budi Santoso (Mahasiswa Demo)',
                'user_email' => 'pendaftar@gmail.com',
                'user_phone' => '089876543210',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Garut (UNIGA)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Anry Sutrisno, S.Pd., M.Si',
                'supervisor_position' => 'Kepala Bidang Aplikasi & Informatika',
                'supervisor_phone' => '081221100101',
                'status' => 'approved',
                'acceptance_message' => 'Selamat, pengajuan Kerja Praktik Anda disetujui di Bidang Aptika. Silakan bawa surat pengantar asli dan surat rekomendasi Bakesbangpol saat hari pertama masuk.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(14),
                'end_date' => now()->addDays(46),
                'submitted_days_ago' => 25,
                'participants' => [
                    ['name' => 'Budi Santoso', 'nim' => '240601210001', 'is_leader' => true, 'phone' => '089876543210'],
                ],
            ],

            // A2. Siswa PKL Kelompok 2 Orang (Guru Pembimbing Lengkap + Sedang Berjalan)
            [
                'user_name' => 'Ahmad Fauzi',
                'user_email' => 'ahmad.smkn1@gmail.com',
                'user_phone' => '081223344001',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 1 Garut',
                'major' => 'Rekayasa Perangkat Lunak (RPL)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Drs. H. Ahmad Sudrajat, M.Pd',
                'teacher_phone' => '081223344556',
                'teacher_email' => 'ahmad.sudrajat@smkn1garut.sch.id',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Anry Sutrisno, S.Pd., M.Si',
                'supervisor_position' => 'Kepala Bidang Aplikasi & Informatika',
                'supervisor_phone' => '081221100101',
                'status' => 'approved',
                'acceptance_message' => 'Selamat, pengajuan PKL tim Anda disetujui pada Bidang Aptika. Silakan membawa surat fisik pengantar asli dari sekolah ke kantor Diskominfo Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(10),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 20,
                'participants' => [
                    ['name' => 'Ahmad Fauzi', 'nim' => '2021001', 'is_leader' => true],
                    ['name' => 'Dina Rosdiana', 'nim' => '2021002', 'is_leader' => false],
                ],
            ],

            // A3. Mahasiswa Magang Kelompok 3 Orang (Periode Akan Datang)
            [
                'user_name' => 'Fajar Ramadhan',
                'user_email' => 'fajar.ui@gmail.com',
                'user_phone' => '081223344002',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Universitas Indonesia (UI)',
                'major' => 'Ilmu Komputer',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Anry Sutrisno, S.Pd., M.Si',
                'supervisor_position' => 'Kepala Bidang Aplikasi & Informatika',
                'supervisor_phone' => '081221100101',
                'status' => 'approved',
                'acceptance_message' => 'Diterima untuk magang riset integrasi layanan publik digital pada arsitektur Satu Data Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(7),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 15,
                'participants' => [
                    ['name' => 'Fajar Ramadhan', 'nim' => '2006512340', 'is_leader' => true],
                    ['name' => 'Alifia Zahra', 'nim' => '2006512341', 'is_leader' => false],
                    ['name' => 'Dimas Surya', 'nim' => '2006512342', 'is_leader' => false],
                ],
            ],

            // A4. Mahasiswa KP Kelompok 3 Orang (Pembimbing: Deden Ferry Martin)
            [
                'user_name' => 'Rian Hidayat',
                'user_email' => 'rian.uniga@gmail.com',
                'user_phone' => '081223344003',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Garut (UNIGA)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Deden Ferry Martin, S.IP',
                'supervisor_position' => 'Sub Koordinator Pengelolaan Aplikasi Informatika',
                'supervisor_phone' => '081221100102',
                'status' => 'approved',
                'acceptance_message' => 'Permohonan Kerja Praktik (KP) disetujui di Bidang Aptika untuk pengembangan fitur portal terpadu.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(5),
                'end_date' => now()->addDays(55),
                'submitted_days_ago' => 14,
                'participants' => [
                    ['name' => 'Rian Hidayat', 'nim' => '240601201300', 'is_leader' => true],
                    ['name' => 'Fikri Ramdani', 'nim' => '240601201301', 'is_leader' => false],
                    ['name' => 'Nabila Putri', 'nim' => '240601201302', 'is_leader' => false],
                ],
            ],

            // A5. SKENARIO: Approved TANPA Surat Balasan PDF (untuk uji upload surat balasan susulan)
            [
                'user_name' => 'Cindy Claudia',
                'user_email' => 'cindy.telkom@gmail.com',
                'user_phone' => '081223344004',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Telkom University',
                'major' => 'Sistem Informasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Deden Ferry Martin, S.IP',
                'supervisor_position' => 'Sub Koordinator Pengelolaan Aplikasi Informatika',
                'supervisor_phone' => '081221100102',
                'status' => 'approved',
                'acceptance_message' => 'Disetujui untuk analisis kebutuhan sistem dan perancangan UI/UX dashboard pelayanan publik. Surat balasan digital akan segera diunggah.',
                'has_reply_letter' => false,
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(70),
                'submitted_days_ago' => 11,
                'participants' => [
                    ['name' => 'Cindy Claudia', 'nim' => '1202204112', 'is_leader' => true],
                    ['name' => 'Reza Firmansyah', 'nim' => '1202204113', 'is_leader' => false],
                ],
            ],

            // A6. SKENARIO: Approved BELUM Ditugaskan Pembimbing Lapangan & Tanpa Surat Balasan
            [
                'user_name' => 'Hendra Wijaya',
                'user_email' => 'hendra.smkn1@gmail.com',
                'user_phone' => '081223344005',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 1 Garut',
                'major' => 'Rekayasa Perangkat Lunak (RPL)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Drs. H. Ahmad Sudrajat, M.Pd',
                'teacher_phone' => '081223344556',
                'teacher_email' => 'ahmad.sudrajat@smkn1garut.sch.id',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => null,
                'supervisor_position' => null,
                'supervisor_phone' => null,
                'status' => 'approved',
                'acceptance_message' => 'Diterima pada Bidang Aptika. Penugasan pembimbing lapangan sedang diproses oleh Kepala Bidang.',
                'has_reply_letter' => false,
                'start_date' => now()->addDays(14),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 9,
                'participants' => [
                    ['name' => 'Hendra Wijaya', 'nim' => '2021045', 'is_leader' => true],
                    ['name' => 'Maya Anggraeni', 'nim' => '2021046', 'is_leader' => false],
                ],
            ],

            // A7. SKENARIO: Approved Dialihkan ke Bidang Berbeda dari Preferensi (Infrastruktur -> Aptika)
            [
                'user_name' => 'Zahra Amelia',
                'user_email' => 'zahra.smkn2@gmail.com',
                'user_phone' => '081223344006',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 2 Garut',
                'major' => 'Rekayasa Perangkat Lunak (RPL)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Yudi Pratama, S.T',
                'teacher_phone' => '081399887766',
                'teacher_email' => 'yudi.p@smkn2garut.sch.id',
                'preferred_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Rifki, S.Kom',
                'supervisor_position' => 'Programmer & Analis Sistem',
                'supervisor_phone' => '081221100103',
                'status' => 'approved',
                'acceptance_message' => 'Berdasarkan relevansi jurusan RPL, tim Anda ditempatkan di Bidang Aptika bersama tim pengembang web.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(3),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 12,
                'participants' => [
                    ['name' => 'Zahra Amelia', 'nim' => '10219901', 'is_leader' => true],
                    ['name' => 'Wildan Fauzan', 'nim' => '10219902', 'is_leader' => false],
                ],
            ],

            // =========================================================================
            // B. APPROVED — BIDANG IKP (Total 7 Peserta / Kuota 8 -> Sisa 1 SLOT!)
            // =========================================================================

            // B1. Mahasiswa Magang Individu
            [
                'user_name' => 'Siti Nurhaliza',
                'user_email' => 'siti.upi@gmail.com',
                'user_phone' => '081223344007',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Universitas Pendidikan Indonesia (UPI)',
                'major' => 'Ilmu Komunikasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'supervisor_name' => 'Herman, S.KOM',
                'supervisor_position' => 'Kepala Bidang Informasi Komunikasi Publik',
                'supervisor_phone' => '081221100201',
                'status' => 'approved',
                'acceptance_message' => 'Pengajuan Magang disetujui di Bidang IKP fokus liputan jurnalistik dan publikasi berita daerah.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(12),
                'end_date' => now()->addDays(48),
                'submitted_days_ago' => 19,
                'participants' => [
                    ['name' => 'Siti Nurhaliza', 'nim' => '2105432', 'is_leader' => true],
                ],
            ],

            // B2. Siswa PKL Kelompok 2 Orang
            [
                'user_name' => 'Aditya Pratama',
                'user_email' => 'aditya.smkn4@gmail.com',
                'user_phone' => '081223344008',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 4 Garut',
                'major' => 'Desain Komunikasi Visual (DKV)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Eni Nuraeni, S.Kom',
                'teacher_phone' => '085220011223',
                'teacher_email' => 'eni.nuraeni@smkn4garut.sch.id',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'supervisor_name' => 'Herman, S.KOM',
                'supervisor_position' => 'Kepala Bidang Informasi Komunikasi Publik',
                'supervisor_phone' => '081221100201',
                'status' => 'approved',
                'acceptance_message' => 'Disetujui untuk produksi konten infografis media sosial resmi Pemkab Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(7),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 16,
                'participants' => [
                    ['name' => 'Aditya Pratama', 'nim' => '22234101', 'is_leader' => true],
                    ['name' => 'Cantika Dewi', 'nim' => '22234102', 'is_leader' => false],
                ],
            ],

            // B3. Mahasiswa KP Kelompok 2 Orang (Pembimbing: Rina Marlina)
            [
                'user_name' => 'Tiara Andini',
                'user_email' => 'tiara.unpad@gmail.com',
                'user_phone' => '081223344009',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Padjadjaran (UNPAD)',
                'major' => 'Jurnalistik Digital',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'supervisor_name' => 'Rina Marlina, S.I.Kom',
                'supervisor_position' => 'Pranata Humas Ahli Muda',
                'supervisor_phone' => '081221100202',
                'status' => 'approved',
                'acceptance_message' => 'Diterima untuk liputan siaran pers, dokumentasi media center, dan penulisan feature news daerah.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(4),
                'end_date' => now()->addDays(64),
                'submitted_days_ago' => 13,
                'participants' => [
                    ['name' => 'Tiara Andini', 'nim' => '140810210088', 'is_leader' => true],
                    ['name' => 'Galih Rakasiwi', 'nim' => '140810210089', 'is_leader' => false],
                ],
            ],

            // B4. SKENARIO: Siswa PKL Approved di IKP tapi BELUM ada Pembimbing Lapangan
            [
                'user_name' => 'Naufal Hakim',
                'user_email' => 'naufal.smkn4@gmail.com',
                'user_phone' => '081223344010',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 4 Garut',
                'major' => 'Broadcasting & Perfilman',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Eni Nuraeni, S.Kom',
                'teacher_phone' => '085220011223',
                'teacher_email' => 'eni.nuraeni@smkn4garut.sch.id',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'supervisor_name' => null,
                'supervisor_position' => null,
                'supervisor_phone' => null,
                'status' => 'approved',
                'acceptance_message' => 'Pengajuan PKL disetujui di Bidang IKP. Pembimbing lapangan akan ditetapkan saat orientasi.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(8),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 8,
                'participants' => [
                    ['name' => 'Naufal Hakim', 'nim' => '22234201', 'is_leader' => true],
                    ['name' => 'Salsaabila Nur', 'nim' => '22234202', 'is_leader' => false],
                ],
            ],

            // =========================================================================
            // C. APPROVED — BIDANG STATISTIK & PERSANDIAN (Total 6 / Kuota 6 -> PENUH!)
            // =========================================================================

            // C1. Mahasiswa KP Kelompok 2 Orang
            [
                'user_name' => 'Dewi Lestari',
                'user_email' => 'dewi.telkom@gmail.com',
                'user_phone' => '081223344011',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Telkom University',
                'major' => 'Sistem Informasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => 'Bidang Statistik & Persandian',
                'supervisor_name' => 'Efita Fitri Irianti, SP., M.EC.DEV',
                'supervisor_position' => 'Kabid Penyelenggaraan Statistik Sektoral',
                'supervisor_phone' => '081221100301',
                'status' => 'approved',
                'acceptance_message' => 'Diterima di Bidang Statistik untuk riset integrasi metadata Satu Data Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(9),
                'end_date' => now()->addDays(51),
                'submitted_days_ago' => 18,
                'participants' => [
                    ['name' => 'Dewi Lestari', 'nim' => '1202204001', 'is_leader' => true],
                    ['name' => 'Bagus Prayoga', 'nim' => '1202204002', 'is_leader' => false],
                ],
            ],

            // C2. Mahasiswa KP Kelompok 3 Orang
            [
                'user_name' => 'Farhan Maulana',
                'user_email' => 'farhan.itg@gmail.com',
                'user_phone' => '081223344012',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Institut Teknologi Garut (ITG)',
                'major' => 'Teknik Industri',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => 'Bidang Statistik & Persandian',
                'supervisor_name' => 'Efita Fitri Irianti, SP., M.EC.DEV',
                'supervisor_position' => 'Kabid Penyelenggaraan Statistik Sektoral',
                'supervisor_phone' => '081221100301',
                'status' => 'approved',
                'acceptance_message' => 'Diterima untuk pengolahan data statistik sektoral kecamatan dan visualisasi indikator makro daerah.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(5),
                'end_date' => now()->addDays(65),
                'submitted_days_ago' => 15,
                'participants' => [
                    ['name' => 'Farhan Maulana', 'nim' => '1906011', 'is_leader' => true],
                    ['name' => 'Sarah Nabila', 'nim' => '1906012', 'is_leader' => false],
                    ['name' => 'Dika Kurniawan', 'nim' => '1906013', 'is_leader' => false],
                ],
            ],

            // C3. Mahasiswa Magang Individu (Menggenapi Kuota Statistik menjadi 6/6 PENUH)
            [
                'user_name' => 'Putra Mahendra',
                'user_email' => 'putra.ipb@gmail.com',
                'user_phone' => '081223344013',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'IPB University',
                'major' => 'Statistika dan Sains Data',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => 'Bidang Statistik & Persandian',
                'supervisor_name' => 'Dedi Supriadi, S.Stat',
                'supervisor_position' => 'Statistisi Ahli Muda',
                'supervisor_phone' => '081221100302',
                'status' => 'approved',
                'acceptance_message' => 'Disetujui untuk pemodelan data statistik sektoral dan validasi dataset portal Satu Data Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(3),
                'end_date' => now()->addDays(87),
                'submitted_days_ago' => 12,
                'participants' => [
                    ['name' => 'Putra Mahendra', 'nim' => 'G1401211055', 'is_leader' => true],
                ],
            ],

            // =========================================================================
            // D. APPROVED — BIDANG INFRASTRUKTUR (Total 6 / Kuota 15 -> Sisa 9)
            // =========================================================================

            // D1. Siswa PKL Kelompok 2 Orang
            [
                'user_name' => 'Irvan Gunawan',
                'user_email' => 'irvan.smkn2@gmail.com',
                'user_phone' => '081223344014',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 2 Garut',
                'major' => 'Teknik Komputer & Jaringan (TKJ)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Yudi Pratama, S.T',
                'teacher_phone' => '081399887766',
                'teacher_email' => 'yudi.p@smkn2garut.sch.id',
                'preferred_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'assigned_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'supervisor_name' => 'Ahmad Hasyim, S.T., MT',
                'supervisor_position' => 'Kabid Infrastruktur Telematika & Persandian',
                'supervisor_phone' => '081221100401',
                'status' => 'approved',
                'acceptance_message' => 'Pengajuan PKL disetujui pada Bidang Infrastruktur Jaringan & Server Room.',
                'has_reply_letter' => true,
                'start_date' => now()->subDays(8),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 17,
                'participants' => [
                    ['name' => 'Irvan Gunawan', 'nim' => '10219981', 'is_leader' => true],
                    ['name' => 'Rizal Syahputra', 'nim' => '10219982', 'is_leader' => false],
                ],
            ],

            // D2. Mahasiswa KP Kelompok 3 Orang
            [
                'user_name' => 'Bagas Pratama',
                'user_email' => 'bagas.polban@gmail.com',
                'user_phone' => '081223344015',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Politeknik Negeri Bandung (POLBAN)',
                'major' => 'Teknik Telekomunikasi & Jaringan',
                'level' => 'D4',
                'preferred_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'assigned_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'supervisor_name' => 'Ahmad Hasyim, S.T., MT',
                'supervisor_position' => 'Kabid Infrastruktur Telematika & Persandian',
                'supervisor_phone' => '081221100401',
                'status' => 'approved',
                'acceptance_message' => 'Disetujui untuk monitoring jaringan fiber optic intra OPD dan konfigurasi firewall server Pemkab Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(6),
                'end_date' => now()->addDays(66),
                'submitted_days_ago' => 14,
                'participants' => [
                    ['name' => 'Bagas Pratama', 'nim' => '211511030', 'is_leader' => true],
                    ['name' => 'Lukman Hakim', 'nim' => '211511031', 'is_leader' => false],
                    ['name' => 'Kevin Sanjaya', 'nim' => '211511032', 'is_leader' => false],
                ],
            ],

            // D3. SKENARIO: Mahasiswa Magang Individu Dialihkan Bidang (Aptika -> Infrastruktur)
            [
                'user_name' => 'Randy Pangalila',
                'user_email' => 'randy.uniga@gmail.com',
                'user_phone' => '081223344016',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Universitas Garut (UNIGA)',
                'major' => 'Sistem Informasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'supervisor_name' => 'Yogi Permana, S.T',
                'supervisor_position' => 'Pengelola Jaringan & Server SPBE',
                'supervisor_phone' => '081221100402',
                'status' => 'approved',
                'acceptance_message' => 'Ditempatkan pada Bidang Infrastruktur Telematika untuk mendukung pemetaan arsitektur SPBE dan layanan server.',
                'has_reply_letter' => true,
                'start_date' => now()->addDays(2),
                'end_date' => now()->addDays(62),
                'submitted_days_ago' => 10,
                'participants' => [
                    ['name' => 'Randy Pangalila', 'nim' => '240601201991', 'is_leader' => true],
                ],
            ],

            // =========================================================================
            // E. PENDING — ANTREAN VERIFIKASI (8 Pengajuan Berbagai Skenario Uji)
            // =========================================================================

            // E1. SKENARIO OVER-QUOTA IKP: Kelompok 2 Org memilih IKP (Sisa Kuota IKP = 1!)
            [
                'user_name' => 'Muhammad Rizky',
                'user_email' => 'rizky.smkn4@gmail.com',
                'user_phone' => '081223344017',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 4 Garut',
                'major' => 'Desain Komunikasi Visual (DKV)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Eni Nuraeni, S.Kom',
                'teacher_phone' => '085220011223',
                'teacher_email' => 'eni.nuraeni@smkn4garut.sch.id',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(14),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 5,
                'participants' => [
                    ['name' => 'Muhammad Rizky', 'nim' => '22234011', 'is_leader' => true],
                    ['name' => 'Annisa Rahmawati', 'nim' => '22234012', 'is_leader' => false],
                ],
            ],

            // E2. SKENARIO SLOT TERAKHIR IKP: Individu 1 Org memilih IKP (Sisa = 1 -> bisa di-approve pas 8/8!) + Guru Tanpa Email
            [
                'user_name' => 'Laila Sari',
                'user_email' => 'laila.smkn1@gmail.com',
                'user_phone' => '081223344018',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 1 Garut',
                'major' => 'Multimedia',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Siti Rohmah, S.Pd',
                'teacher_phone' => '082118877665',
                'teacher_email' => null, // Email guru bersifat opsional
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(15),
                'end_date' => now()->addMonths(2),
                'submitted_days_ago' => 4,
                'participants' => [
                    ['name' => 'Laila Sari', 'nim' => '22231088', 'is_leader' => true],
                ],
            ],

            // E3. SKENARIO APPROVE NORMAL: Mahasiswa KP Kelompok 2 Org memilih Aptika (Kuota Longgar)
            [
                'user_name' => 'Rina Kurnia',
                'user_email' => 'rina.unpad@gmail.com',
                'user_phone' => '081223344019',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Padjadjaran (UNPAD)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(12),
                'end_date' => now()->addDays(72),
                'submitted_days_ago' => 4,
                'participants' => [
                    ['name' => 'Rina Kurnia', 'nim' => '140810210015', 'is_leader' => true],
                    ['name' => 'Dwi Prasetyo', 'nim' => '140810210016', 'is_leader' => false],
                ],
            ],

            // E4. SKENARIO CC EMAIL GURU: Siswa PKL Individu memilih Infrastruktur (Guru Pembimbing Lengkap)
            [
                'user_name' => 'Bayu Pratama',
                'user_email' => 'bayu.smkn1@gmail.com',
                'user_phone' => '081223344020',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 1 Garut',
                'major' => 'Teknik Jaringan Komputer & Telekomunikasi (TJKT)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Asep Saepuloh, M.Kom',
                'teacher_phone' => '082119988771',
                'teacher_email' => 'asep.saepuloh@smkn1garut.sch.id',
                'preferred_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(10),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 3,
                'participants' => [
                    ['name' => 'Bayu Pratama', 'nim' => '22231045', 'is_leader' => true],
                ],
            ],

            // E5. SKENARIO BIDANG PENUH (0 SLOT): Kelompok 3 Org memilih Statistik (Kuota 6/6 PENUH!)
            [
                'user_name' => 'Tegar Prakoso',
                'user_email' => 'tegar.itb@gmail.com',
                'user_phone' => '081223344021',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Institut Teknologi Bandung (ITB)',
                'major' => 'Matematika & Sains Data',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(20),
                'end_date' => now()->addDays(80),
                'submitted_days_ago' => 3,
                'participants' => [
                    ['name' => 'Tegar Prakoso', 'nim' => '10121041', 'is_leader' => true],
                    ['name' => 'Nadia Azzahra', 'nim' => '10121042', 'is_leader' => false],
                    ['name' => 'Raka Pratama', 'nim' => '10121043', 'is_leader' => false],
                ],
            ],

            // E6. SKENARIO TANPA PREFERENSI BIDANG: preferred_department_id = null (Opsional)
            [
                'user_name' => 'Melati Kusuma',
                'user_email' => 'melati.upi@gmail.com',
                'user_phone' => '081223344022',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Universitas Pendidikan Indonesia (UPI)',
                'major' => 'Pendidikan Ilmu Komputer',
                'level' => 'S1',
                'preferred_dept' => null,
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(18),
                'end_date' => now()->addDays(108),
                'submitted_days_ago' => 2,
                'participants' => [
                    ['name' => 'Melati Kusuma', 'nim' => '2109876', 'is_leader' => true],
                ],
            ],

            // E7. SKENARIO KELOMPOK BESAR (4 Orang): Uji Pengurangan 4 Slot Sekaligus
            [
                'user_name' => 'Ilham Fauzan',
                'user_email' => 'ilham.uniga@gmail.com',
                'user_phone' => '081223344023',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Garut (UNIGA)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(21),
                'end_date' => now()->addDays(81),
                'submitted_days_ago' => 1,
                'participants' => [
                    ['name' => 'Ilham Fauzan', 'nim' => '240601210101', 'is_leader' => true],
                    ['name' => 'Rizki Maulana', 'nim' => '240601210102', 'is_leader' => false],
                    ['name' => 'Putri Rahayu', 'nim' => '240601210103', 'is_leader' => false],
                    ['name' => 'Yoga Pratama', 'nim' => '240601210104', 'is_leader' => false],
                ],
            ],

            // =========================================================================
            // F. REJECTED & PENGAJUAN ULANG (4 Rejected + 1 Daftar Ulang Pending)
            // =========================================================================

            // F1a. SKENARIO MULTI-RIWAYAT (Bagian 1): Pengajuan pertama Gilang DITOLAK 10 hari lalu
            [
                'user_name' => 'Gilang Ramadhan',
                'user_email' => 'gilang.itg@gmail.com',
                'user_phone' => '081223344024',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Institut Teknologi Garut (ITG)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => null,
                'status' => 'rejected',
                'rejection_reason' => 'Mohon maaf, kuota peserta magang pada Bidang Statistik & Persandian untuk periode kuartal ini sudah penuh. Silakan ajukan ulang dengan memilih bidang alternatif.',
                'has_reply_letter' => false,
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(70),
                'submitted_days_ago' => 10,
                'participants' => [
                    ['name' => 'Gilang Ramadhan', 'nim' => '1806041', 'is_leader' => true],
                    ['name' => 'Maya Sandi', 'nim' => '1806042', 'is_leader' => false],
                ],
            ],

            // F1b. SKENARIO MULTI-RIWAYAT (Bagian 2): Gilang mengajukan ulang ke Aptika (Status PENDING)
            [
                'user_name' => 'Gilang Ramadhan',
                'user_email' => 'gilang.itg@gmail.com',
                'user_phone' => '081223344024',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Institut Teknologi Garut (ITG)',
                'major' => 'Teknik Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => null,
                'status' => 'pending',
                'start_date' => now()->addDays(15),
                'end_date' => now()->addDays(75),
                'submitted_days_ago' => 1,
                'participants' => [
                    ['name' => 'Gilang Ramadhan', 'nim' => '1806041', 'is_leader' => true],
                    ['name' => 'Maya Sandi', 'nim' => '1806042', 'is_leader' => false],
                ],
            ],

            // F2. SKENARIO REJECTED DENGAN SURAT PENOLAKAN PDF (Siswa PKL)
            [
                'user_name' => 'Salma Azzahra',
                'user_email' => 'salma.smkn3@gmail.com',
                'user_phone' => '081223344025',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 3 Garut',
                'major' => 'Perkantoran & Administrasi Digital',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Hj. Dedeh Kurniasih, S.Pd',
                'teacher_phone' => '081322114455',
                'teacher_email' => 'dedeh.k@smkn3garut.sch.id',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => null,
                'status' => 'rejected',
                'rejection_reason' => 'Berkas surat pengantar yang diunggah belum dibubuhi tanda tangan dan stempel resmi Kepala Sekolah. Silakan perbaiki dokumen lalu ajukan pendaftaran ulang.',
                'has_reply_letter' => true,
                'reply_letter_path' => 'reply_letters/demo_surat_penolakan.pdf',
                'start_date' => now()->addDays(14),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 7,
                'participants' => [
                    ['name' => 'Salma Azzahra', 'nim' => '22233001', 'is_leader' => true],
                    ['name' => 'Fitri Handayani', 'nim' => '22233002', 'is_leader' => false],
                ],
            ],

            // F3. SKENARIO REJECTED TANPA SURAT PENOLAKAN (Mahasiswa Magang Individu)
            [
                'user_name' => 'Rafi Akbar',
                'user_email' => 'rafi.unjani@gmail.com',
                'user_phone' => '081223344026',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Universitas Jenderal Achmad Yani (UNJANI)',
                'major' => 'Informatika',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => null,
                'status' => 'rejected',
                'rejection_reason' => 'Durasi pelaksanaan magang yang diajukan (10 hari) belum memenuhi ketentuan minimal pelaksanaan magang di Diskominfo Garut (minimal 30 hari kalender).',
                'has_reply_letter' => false,
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(20),
                'submitted_days_ago' => 6,
                'participants' => [
                    ['name' => 'Rafi Akbar', 'nim' => '3411211099', 'is_leader' => true],
                ],
            ],

            // F4. SKENARIO REJECTED DENGAN SURAT PENOLAKAN (Kelompok 3 Siswa SMK)
            [
                'user_name' => 'Tari Wulandari',
                'user_email' => 'tari.smkypc@gmail.com',
                'user_phone' => '081223344027',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMK YPC Tasikmalaya',
                'major' => 'Rekayasa Perangkat Lunak (RPL)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Dadan Ramdani, S.Kom',
                'teacher_phone' => '085295501122',
                'teacher_email' => 'dadan@smkypc.sch.id',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => null,
                'status' => 'rejected',
                'rejection_reason' => 'Kuota penempatan Bidang Statistik & Persandian telah penuh untuk periode berjalan.',
                'has_reply_letter' => true,
                'reply_letter_path' => 'reply_letters/demo_surat_penolakan.pdf',
                'start_date' => now()->addDays(12),
                'end_date' => now()->addMonths(3),
                'submitted_days_ago' => 8,
                'participants' => [
                    ['name' => 'Tari Wulandari', 'nim' => '22238011', 'is_leader' => true],
                    ['name' => 'Sinta Dewi', 'nim' => '22238012', 'is_leader' => false],
                    ['name' => 'Mila Kartika', 'nim' => '22238013', 'is_leader' => false],
                ],
            ],

            // =========================================================================
            // G. COMPLETED — PROGRAM SELESAI (4 Pengajuan di Semua 4 Bidang)
            // =========================================================================

            // G1. Completed — Mahasiswa Magang (Aptika)
            [
                'user_name' => 'Kiki Faturrahman',
                'user_email' => 'kiki.polsri@gmail.com',
                'user_phone' => '081223344028',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'Magang',
                'institution_name' => 'Politeknik Negeri Sriwijaya (POLSRI)',
                'major' => 'Manajemen Informatika',
                'level' => 'D3',
                'preferred_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'assigned_dept' => 'Bidang Aplikasi Informatika (Aptika)',
                'supervisor_name' => 'Anry Sutrisno, S.Pd., M.Si',
                'supervisor_position' => 'Kepala Bidang Aplikasi & Informatika',
                'supervisor_phone' => '081221100101',
                'status' => 'completed',
                'acceptance_message' => 'Disetujui untuk praktik magang pengembangan sistem pelaporan digital.',
                'has_reply_letter' => true,
                'start_date' => now()->subMonths(3),
                'end_date' => now()->subDays(5),
                'submitted_days_ago' => 100,
                'participants' => [
                    ['name' => 'Kiki Faturrahman', 'nim' => '06214083', 'is_leader' => true],
                    ['name' => 'Rina Aprilia', 'nim' => '06214084', 'is_leader' => false],
                ],
            ],

            // G2. Completed — Siswa PKL (Infrastruktur)
            [
                'user_name' => 'Yusuf Maulana',
                'user_email' => 'yusuf.smkn1@gmail.com',
                'user_phone' => '081223344029',
                'applicant_status' => 'Siswa',
                'program_type' => 'PKL',
                'institution_name' => 'SMKN 1 Garut',
                'major' => 'Teknik Komputer & Jaringan (TKJ)',
                'level' => 'SMA/SMK',
                'teacher_name' => 'Asep Saepuloh, M.Kom',
                'teacher_phone' => '082119988771',
                'teacher_email' => 'asep.saepuloh@smkn1garut.sch.id',
                'preferred_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'assigned_dept' => 'Bidang Infrastruktur Telematika & E-Government',
                'supervisor_name' => 'Ahmad Hasyim, S.T., MT',
                'supervisor_position' => 'Kabid Infrastruktur Telematika & Persandian',
                'supervisor_phone' => '081221100401',
                'status' => 'completed',
                'acceptance_message' => 'Disetujui untuk praktik instalasi dan pemeliharaan jaringan LAN/WAN lingkungan Pemkab Garut.',
                'has_reply_letter' => true,
                'start_date' => now()->subMonths(4),
                'end_date' => now()->subDays(14),
                'submitted_days_ago' => 130,
                'participants' => [
                    ['name' => 'Yusuf Maulana', 'nim' => '21221011', 'is_leader' => true],
                    ['name' => 'Fadil Akbar', 'nim' => '21221012', 'is_leader' => false],
                ],
            ],

            // G3. Completed — Mahasiswa KP Individu (IKP)
            [
                'user_name' => 'Dinda Permata',
                'user_email' => 'dinda.uniga@gmail.com',
                'user_phone' => '081223344030',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Universitas Garut (UNIGA)',
                'major' => 'Ilmu Komunikasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'assigned_dept' => 'Bidang Informasi & Komunikasi Publik (IKP)',
                'supervisor_name' => 'Herman, S.KOM',
                'supervisor_position' => 'Kepala Bidang Informasi Komunikasi Publik',
                'supervisor_phone' => '081221100201',
                'status' => 'completed',
                'acceptance_message' => 'Disetujui untuk penyusunan konten publikasi informasi layanan masyarakat.',
                'has_reply_letter' => true,
                'start_date' => now()->subMonths(3),
                'end_date' => now()->subDays(30),
                'submitted_days_ago' => 110,
                'participants' => [
                    ['name' => 'Dinda Permata', 'nim' => '240501200044', 'is_leader' => true],
                ],
            ],

            // G4. Completed — Mahasiswa KP Kelompok (Statistik & Persandian)
            [
                'user_name' => 'Arya Nugraha',
                'user_email' => 'arya.itg@gmail.com',
                'user_phone' => '081223344031',
                'applicant_status' => 'Mahasiswa',
                'program_type' => 'KP',
                'institution_name' => 'Institut Teknologi Garut (ITG)',
                'major' => 'Sistem Informasi',
                'level' => 'S1',
                'preferred_dept' => 'Bidang Statistik & Persandian',
                'assigned_dept' => 'Bidang Statistik & Persandian',
                'supervisor_name' => 'Efita Fitri Irianti, SP., M.EC.DEV',
                'supervisor_position' => 'Kabid Penyelenggaraan Statistik Sektoral',
                'supervisor_phone' => '081221100301',
                'status' => 'completed',
                'acceptance_message' => 'Disetujui untuk penyusunan katalog metadata statistik sektoral perangkat daerah.',
                'has_reply_letter' => true,
                'start_date' => now()->subMonths(3),
                'end_date' => now()->subDays(21),
                'submitted_days_ago' => 105,
                'participants' => [
                    ['name' => 'Arya Nugraha', 'nim' => '1906091', 'is_leader' => true],
                    ['name' => 'Nisa Nuraini', 'nim' => '1906092', 'is_leader' => false],
                ],
            ],
        ];

        foreach ($dummyRegistrations as $regData) {
            $user = User::firstOrCreate(
                ['email_hash' => User::hashEmail($regData['user_email'])],
                [
                    'email' => $regData['user_email'],
                    'name' => $regData['user_name'],
                    'phone' => $regData['user_phone'] ?? ('08' . rand(100000000, 999999999)),
                    'password' => null,
                    'role' => 'pendaftar',
                    'email_verified_at' => now(),
                ]
            );

            $prefDept = isset($regData['preferred_dept']) ? ($createdDepts[$regData['preferred_dept']] ?? null) : null;
            $assDept = isset($regData['assigned_dept']) ? ($createdDepts[$regData['assigned_dept']] ?? null) : null;

            // Idempotency check: cegah duplikasi registrasi saat php artisan db:seed dijalankan ulang
            $existingReg = Registration::where('user_id', $user->id)
                ->where('status', $regData['status'])
                ->where('program_type', $regData['program_type'])
                ->where('preferred_department_id', $prefDept?->id)
                ->first();

            if ($existingReg) {
                // Pastikan field baru seperti supervisor_phone tetap tersinkronisasi pada data existing
                $existingReg->update([
                    'department_id' => $assDept?->id,
                    'supervisor_name' => $regData['supervisor_name'] ?? null,
                    'supervisor_position' => $regData['supervisor_position'] ?? null,
                    'supervisor_phone' => $regData['supervisor_phone'] ?? null,
                    'acceptance_message' => $regData['acceptance_message'] ?? null,
                    'rejection_reason' => $regData['rejection_reason'] ?? null,
                    'start_date' => $regData['start_date'] ?? $existingReg->start_date,
                    'end_date' => $regData['end_date'] ?? $existingReg->end_date,
                ]);

                $hasReply = $regData['has_reply_letter'] ?? ($regData['status'] === 'approved');
                if ($hasReply) {
                    ReplyLetter::firstOrCreate(
                        ['registration_id' => $existingReg->id],
                        [
                            'file_path' => $regData['reply_letter_path'] ?? 'reply_letters/demo_surat_balasan.pdf',
                            'uploaded_by' => $admin->id,
                            'uploaded_at' => now(),
                        ]
                    );
                } else {
                    ReplyLetter::where('registration_id', $existingReg->id)->delete();
                }

                continue;
            }

            $submittedAt = now()->subDays($regData['submitted_days_ago'] ?? 2);

            $reg = Registration::create([
                'user_id' => $user->id,
                'applicant_status' => $regData['applicant_status'],
                'program_type' => $regData['program_type'],
                'preferred_department_id' => $prefDept?->id,
                'department_id' => $assDept?->id,
                'participant_count' => count($regData['participants']),
                'start_date' => $regData['start_date'] ?? now()->addDays(7),
                'end_date' => $regData['end_date'] ?? now()->addMonths(2),
                'status' => $regData['status'],
                'rejection_reason' => $regData['rejection_reason'] ?? null,
                'acceptance_message' => $regData['acceptance_message'] ?? null,
                'supervisor_name' => $regData['supervisor_name'] ?? null,
                'supervisor_position' => $regData['supervisor_position'] ?? null,
                'supervisor_phone' => $regData['supervisor_phone'] ?? null,
                'verified_by' => $regData['status'] !== 'pending' ? $admin->id : null,
                'verified_at' => $regData['status'] !== 'pending' ? $submittedAt->copy()->addDay() : null,
                'placed_at' => in_array($regData['status'], ['approved', 'completed']) ? $submittedAt->copy()->addDay() : null,
                'submitted_at' => $submittedAt,
                'created_at' => $submittedAt,
                'updated_at' => $submittedAt,
            ]);

            // Institusi & Guru Pembimbing
            RegistrationInstitution::create([
                'registration_id' => $reg->id,
                'institution_name' => $regData['institution_name'],
                'institution_address' => 'Kabupaten Garut / Jawa Barat',
                'contact_person' => $regData['applicant_status'] === 'Siswa' ? 'Bagian Humas / Hubin SMK' : 'Bagian Akademik / Kemahasiswaan',
                'contact_phone' => '0262-' . rand(100000, 999999),
                'teacher_name' => $regData['teacher_name'] ?? null,
                'teacher_phone' => $regData['teacher_phone'] ?? null,
                'teacher_email' => $regData['teacher_email'] ?? null,
            ]);

            // Anggota Peserta (Ketua & Anggota)
            foreach ($regData['participants'] as $p) {
                RegistrationParticipant::create([
                    'registration_id' => $reg->id,
                    'full_name' => $p['name'],
                    'nis_nim' => $p['nim'],
                    'institution_level' => $regData['level'],
                    'major' => $regData['major'],
                    'semester_or_grade' => $regData['level'] === 'SMA/SMK' ? 'Kelas XII' : 'Semester 6',
                    'phone' => $p['phone'] ?? ($p['is_leader'] ? ($regData['user_phone'] ?? ('08' . rand(100000000, 999999999))) : null),
                    'email' => $p['is_leader'] ? $regData['user_email'] : null,
                    'is_leader' => $p['is_leader'],
                ]);
            }

            // Dokumen Surat Pengantar Resmi
            Document::create([
                'registration_id' => $reg->id,
                'document_category' => 'surat_pengantar',
                'file_name' => 'Surat_Pengantar_' . str_replace([' ', '(', ')'], ['_', '', ''], $regData['institution_name']) . '.pdf',
                'file_path' => 'documents/demo_surat_pengantar.pdf',
                'file_type' => 'pdf',
                'uploaded_at' => $submittedAt,
            ]);

            // Surat Balasan Digital (untuk Approved / Completed / Rejected tertentu)
            $hasReply = $regData['has_reply_letter'] ?? in_array($regData['status'], ['approved', 'completed']);
            if ($hasReply) {
                ReplyLetter::create([
                    'registration_id' => $reg->id,
                    'file_path' => $regData['reply_letter_path'] ?? 'reply_letters/demo_surat_balasan.pdf',
                    'uploaded_by' => $admin->id,
                    'uploaded_at' => $submittedAt->copy()->addDay(),
                ]);
            }
        }

        // 5. Sinkronisasi otomatis quota_used berdasarkan registrasi berstatus approved di DB
        QuotaService::syncDepartmentQuotas();
    }

    /**
     * Buat file PDF minimal yang valid pada disk public agar preview & download PDF berfungsi saat pengujian.
     */
    private function ensureDummyPdfExists(string $relativePath, string $title): void
    {
        if (Storage::disk('public')->exists($relativePath)) {
            return;
        }

        $safeTitle = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title);
        $stream = "BT /F1 14 Tf 50 750 Td ({$safeTitle}) Tj 0 -24 Td /F1 11 Tf (Dokumen dummy pengujian sistem PORMA - Diskominfo Kabupaten Garut.) Tj ET";
        $streamLen = strlen($stream);

        $objects = [
            1 => "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            2 => "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            3 => "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
            4 => "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            5 => "5 0 obj\n<< /Length {$streamLen} >>\nstream\n{$stream}\nendstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        Storage::disk('public')->put($relativePath, $pdf);
    }
}
