<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kas;
use App\Models\Materi;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Rapor;
use App\Models\Ruangan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh supaya aplikasi terlihat sudah berjalan ±3 bulan.
 * Semua tanggal dihitung dari hari ini, jadi aman dijalankan kapan saja.
 *
 *   php artisan demo:reset     (hapus semua data lalu isi ulang)
 */
class DemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@bimbel.test';

    public const ADMIN_PASSWORD = 'admin123';

    public const TENTOR_EMAIL = 'tentor@bimbel.test';

    public const TENTOR_PASSWORD = 'tentor123';

    private Carbon $hariIni;

    public function run(): void
    {
        mt_srand(2026); // hasil acak selalu sama setiap reset
        $this->hariIni = today();

        $this->pengaturan();
        [$admin, $tentor] = $this->pengguna();
        $program = $this->programDanRuangan($tentor);
        $siswa = $this->siswa($program);
        $this->absensi($siswa, $admin);
        $this->pembayaran($siswa, $admin);
        $this->kas($siswa, $admin);
        $this->rapor($siswa, $tentor);
        $this->pendaftar($program);
        $this->materi($program);
    }

    /**
     * Catatan materi per pertemuan, maju sedikit demi sedikit sesuai jadwal.
     * Sebagian kecil sengaja kosong (tentor lupa mengisi).
     */
    private function materi(array $program): void
    {
        $topik = [
            'calistung' => ['Mengenal huruf A–J', 'Mengenal huruf K–T', 'Mengenal huruf U–Z', 'Membaca suku kata ba-bi-bu-be-bo', 'Membaca suku kata ca-ci-cu-ce-co', 'Menulis nama sendiri', 'Berhitung 1–10 dengan benda', 'Penjumlahan sampai 10', 'Pengurangan sampai 10', 'Membaca kata dua suku kata'],
            'sd13' => ['Penjumlahan bersusun', 'Pengurangan bersusun', 'Perkalian 1–5', 'Perkalian 6–10', 'Pembagian sederhana', 'Membaca jam', 'Mengenal nilai uang', 'Bangun datar', 'Membaca pemahaman', 'Menulis kalimat sederhana'],
            'sd46' => ['Pecahan senilai', 'Penjumlahan & pengurangan pecahan', 'KPK dan FPB', 'Bilangan bulat negatif', 'Luas & keliling bangun datar', 'Volume kubus dan balok', 'Debit', 'Skala dan denah', 'Rata-rata (statistika)', 'Soal cerita pecahan'],
            'smp' => ['Bilangan bulat & pecahan', 'Himpunan', 'Aljabar: suku sejenis', 'Persamaan linear satu variabel', 'Pertidaksamaan linear satu variabel', 'Perbandingan senilai & berbalik nilai', 'Aritmetika sosial: untung & rugi', 'Garis dan sudut', 'Segi empat dan segitiga', 'Latihan soal ulangan'],
            'inggris' => ['Greetings & introducing myself', 'Numbers 1–20', 'Colors & shapes', 'Family members', 'Animals', 'Fruits & vegetables', 'Days of the week', 'Parts of the body', 'Things in my classroom', 'I like… / I don\'t like…'],
        ];

        // Tanggal pertemuan tiap kelas = tanggal yang sudah ada absensinya.
        $pertemuan = Absensi::selectRaw('program_id, tanggal')->distinct()->orderBy('tanggal')->get()
            ->groupBy('program_id');
        $tentor = Jadwal::pluck('user_id', 'program_id');

        foreach ($program as $kunci => $p) {
            $tanggal = $pertemuan[$p->id] ?? collect();
            $jumlah = max(1, $tanggal->count());
            foreach ($tanggal->values() as $i => $a) {
                if (mt_rand(1, 100) <= 8) {
                    continue;
                }
                $judul = $topik[$kunci][intdiv($i * count($topik[$kunci]), $jumlah)];
                $hal = 2 + $i * 2;
                Materi::create([
                    'tanggal' => $a->tanggal->toDateString(),
                    'program_id' => $p->id,
                    'isi' => "{$judul}, sampai hal. {$hal}.".(mt_rand(1, 3) === 1 ? ' PR: latihan hal. '.($hal + 1).'.' : ''),
                    'user_id' => $tentor[$p->id] ?? null,
                ]);
            }
        }
    }

    /** 2 calon siswa yang mengisi formulir online dan belum diproses admin. */
    private function pendaftar(array $program): void
    {
        Pendaftaran::forceCreate([
            'nama' => 'Gibran Alfarizi', 'tanggal_lahir' => $this->hariIni->copy()->subYears(6)->subMonths(4)->toDateString(),
            'sekolah' => 'TK Pertiwi, kelompok B', 'program_id' => $program['calistung']->id,
            'nama_ortu' => 'Ibu Ratna Dewi', 'no_wa_ortu' => '081355512345', 'alamat' => 'Jl. Melati No. 12',
            'catatan' => 'Panggilannya Gibran. Bisa ikut kelas sore.',
            'created_at' => $this->hariIni->copy()->subDay()->setTime(19, 24),
        ]);
        Pendaftaran::forceCreate([
            'nama' => 'Salma Nur Aini', 'sekolah' => 'SMP Negeri 2, kelas 8',
            'nama_ortu' => 'Bapak Hendra', 'no_wa_ortu' => '085766612121',
            'created_at' => $this->hariIni->copy()->setTime(7, 10),
        ]);
    }

    // ------------------------------------------------------------------

    private function pengaturan(): void
    {
        Pengaturan::query()->delete();
        Pengaturan::lupakanCache();
        $tahun = $this->hariIni->month >= 7 ? $this->hariIni->year : $this->hariIni->year - 1;

        Pengaturan::create(array_merge(Pengaturan::bawaan(), [
            'nama_bimbel' => 'Bimbel Cahaya Ilmu',
            'tagline' => 'Belajar sore, ceria dan berprestasi',
            'alamat' => 'Jl. Merpati No. 12, Kel. Sukamaju, Kec. Sukajadi',
            'telepon' => '0812-3456-7890',
            'email' => 'info@cahayailmu.test',
            'logo' => $this->buatLogo(),
            'nama_pimpinan' => 'Hj. Fatimah Zahra, S.Pd.',
            'jabatan_pimpinan' => 'Pimpinan Bimbel',
            'kota' => 'Padang',
            'ttd' => $this->buatTandaTangan(),
            'tahun_ajaran' => $tahun.'/'.($tahun + 1),
            'semester' => $this->hariIni->month >= 7 ? 'Ganjil' : 'Genap',
            'jam_buka' => '14:00',
            'jam_tutup' => '20:00',
            'hari_buka' => [1, 2, 3, 4, 5, 6],
        ]));
        Pengaturan::lupakanCache();
    }

    private function pengguna(): array
    {
        $admin = User::create([
            'name' => 'Fatimah Zahra', 'role' => 'admin', 'no_wa' => '081234567890',
            'email' => self::ADMIN_EMAIL, 'password' => self::ADMIN_PASSWORD, 'aktif' => true,
        ]);

        $tentor = [];
        foreach ([
            'rina' => ['Rina Wulandari', '081277001122', self::TENTOR_EMAIL, self::TENTOR_PASSWORD],
            'ahmad' => ['Ahmad Fauzi', '081366778899', null, null],
            'siti' => ['Siti Aisyah', '085263114455', null, null],
            'dimas' => ['Dimas Prasetyo', '082170553311', null, null],
            'laila' => ['Nur Laila', '081398765432', null, null],
        ] as $kunci => [$nama, $wa, $email, $sandi]) {
            $tentor[$kunci] = User::create([
                'name' => $nama, 'role' => 'tentor', 'no_wa' => $wa,
                'email' => $email, 'password' => $sandi, 'aktif' => true,
            ]);
        }

        return [$admin, $tentor];
    }

    private function programDanRuangan(array $t): array
    {
        $p = [];
        foreach ([
            'calistung' => ['Calistung', 150000],
            'sd13' => ['SD Kelas 1–3', 175000],
            'sd46' => ['SD Kelas 4–6', 200000],
            'smp' => ['SMP Matematika', 250000],
            'inggris' => ['Bahasa Inggris Anak', 150000],
        ] as $k => [$nama, $spp]) {
            $p[$k] = Program::create(['nama' => $nama, 'spp' => $spp]);
        }

        $r1 = Ruangan::create(['nama' => 'Ruang 1 (Depan)']);
        $r2 = Ruangan::create(['nama' => 'Ruang 2 (Tengah)']);
        $r3 = Ruangan::create(['nama' => 'Ruang 3 (Atas)']);

        // [hari, mulai, selesai, program, tentor, ruangan]
        $jadwal = [
            [1, '14:00', '15:30', 'calistung', 'rina', $r1],
            [1, '15:30', '17:00', 'sd13', 'siti', $r1],
            [1, '16:00', '17:30', 'smp', 'ahmad', $r3],
            [2, '14:00', '15:30', 'sd46', 'dimas', $r2],
            [2, '15:30', '17:00', 'inggris', 'laila', $r1],
            [2, '18:30', '20:00', 'smp', 'ahmad', $r3],
            [3, '14:00', '15:30', 'calistung', 'rina', $r1],
            [3, '15:30', '17:00', 'sd13', 'siti', $r1],
            [3, '16:00', '17:30', 'smp', 'ahmad', $r3],
            [3, '16:30', '18:00', 'inggris', 'ahmad', $r2],   // BENTROK: Ahmad mengajar 2 kelas sekaligus
            [4, '14:00', '15:30', 'sd46', 'dimas', $r2],
            [4, '14:30', '16:00', 'calistung', 'rina', $r2],  // BENTROK: Ruang 2 dipakai 2 kelas
            [4, '15:30', '17:00', 'inggris', 'laila', $r1],
            [5, '14:00', '15:30', 'calistung', 'rina', $r1],
            [5, '15:30', '17:00', 'sd13', 'siti', $r2],
            [5, '18:30', '20:00', 'smp', 'ahmad', $r3],
            [6, '14:00', '15:30', 'sd46', 'dimas', $r1],
            [6, '15:30', '17:00', 'inggris', 'laila', $r2],
        ];
        foreach ($jadwal as [$hari, $mulai, $selesai, $prog, $ten, $ruang]) {
            Jadwal::create([
                'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
                'program_id' => $p[$prog]->id, 'user_id' => $t[$ten]->id, 'ruangan_id' => $ruang->id,
            ]);
        }

        return $p;
    }

    /** ±60 siswa. Mengembalikan daftar objek berisi model + info bantu untuk data lain. */
    private function siswa(array $program): array
    {
        $laki = ['Muhammad', 'Ahmad', 'Rafi', 'Fajar', 'Rizky', 'Bima', 'Arka', 'Daffa', 'Fathan', 'Hafiz', 'Ilham', 'Kevin', 'Naufal', 'Rayyan', 'Zaki', 'Alif', 'Farhan', 'Galih', 'Raka', 'Yusuf', 'Dzaki', 'Abdullah', 'Aditya', 'Reza', 'Haikal'];
        $perempuan = ['Aisyah', 'Nadia', 'Salsabila', 'Zahra', 'Khanza', 'Alya', 'Keisha', 'Nayla', 'Syifa', 'Azzahra', 'Hana', 'Putri', 'Raisa', 'Annisa', 'Kirana', 'Naura', 'Fatimah', 'Shafa', 'Aurel', 'Bunga', 'Cinta', 'Dinda', 'Rahma', 'Meisya', 'Tsabita'];
        $belakang = ['Pratama', 'Ramadhan', 'Saputra', 'Hidayat', 'Putri', 'Lestari', 'Maulana', 'Firmansyah', 'Nugraha', 'Wijaya', 'Kurniawan', 'Syahputra', 'Rahmadani', 'Anggraini', 'Fadillah', 'Hakim', 'Azhari', 'Permata', 'Safitri', 'Utama', 'Febrian', 'Gusti', 'Chaniago', 'Piliang', 'Koto', 'Tanjung', 'Sikumbang'];
        $prefixWa = ['0812', '0813', '0821', '0822', '0852', '0853', '0857', '0878', '0896', '0831'];

        $sebaran = ['calistung' => 11, 'sd13' => 14, 'sd46' => 14, 'smp' => 11, 'inggris' => 10];
        $keluar = ['sd13' => 1, 'sd46' => 1, 'smp' => 1, 'inggris' => 1];   // 4 siswa sudah berhenti
        $baru = ['calistung' => 1, 'sd13' => 1, 'inggris' => 1];             // 3 siswa baru bulan ini/lalu
        $awalData = $this->hariIni->copy()->subMonths(3)->startOfMonth();

        $hasil = [];
        $dipakai = [];
        foreach ($sebaran as $kunci => $jumlah) {
            for ($i = 0; $i < $jumlah; $i++) {
                do {
                    $lk = mt_rand(0, 1) === 1;
                    $depan = $lk ? $laki[array_rand($laki)] : $perempuan[array_rand($perempuan)];
                    $akhir = $belakang[array_rand($belakang)];
                    if (! $lk && $akhir === 'Maulana') {
                        $akhir = 'Putri';
                    }
                    $nama = $depan.' '.$akhir;
                } while (isset($dipakai[$nama]));
                $dipakai[$nama] = true;

                // Tanggal masuk: kebanyakan siswa lama; beberapa siswa baru.
                $isBaru = $i < ($baru[$kunci] ?? 0);
                $isKeluar = ! $isBaru && $i >= $jumlah - ($keluar[$kunci] ?? 0);
                $masuk = $isBaru
                    ? $this->hariIni->copy()->subDays(mt_rand(3, 40))
                    : Carbon::create($this->hariIni->year - 1, 7, 1)->addDays(mt_rand(0, 420));
                if (! $isBaru && $masuk->gt($awalData)) {
                    $masuk = $awalData->copy()->subDays(mt_rand(5, 120));
                }
                $tglKeluar = $isKeluar ? $this->hariIni->copy()->subMonths(2)->startOfMonth()->addDays(mt_rand(0, 20)) : null;

                $siswa = Siswa::create([
                    'nama' => $nama,
                    'program_id' => $program[$kunci]->id,
                    'no_wa_ortu' => $prefixWa[array_rand($prefixWa)].mt_rand(1000, 9999).mt_rand(1000, 9999),
                    'tanggal_masuk' => $masuk->toDateString(),
                    'status' => $isKeluar ? 'keluar' : 'aktif',
                    'catatan' => $isKeluar ? 'Berhenti: pindah rumah.' : null,
                ]);

                $hasil[] = (object) [
                    'model' => $siswa,
                    'masuk' => $masuk->copy()->startOfDay(),
                    'keluar' => $tglKeluar,
                    'rajin' => mt_rand(78, 98) / 100,   // peluang hadir
                    'tertib' => mt_rand(0, 100) / 100,  // makin tinggi makin cepat bayar SPP
                ];
            }
        }

        return $hasil;
    }

    private function absensi(array $siswa, User $admin): void
    {
        $jadwal = Jadwal::all();
        $perProgram = collect($siswa)->groupBy(fn ($s) => $s->model->program_id);
        $mulai = $this->hariIni->copy()->subMonths(3);
        $baris = [];

        for ($d = $mulai->copy(); $d->lte($this->hariIni); $d->addDay()) {
            $hariIniBelumMulai = $d->isSameDay($this->hariIni) && now()->format('H:i') < '17:00';
            if ($hariIniBelumMulai) {
                continue; // absensi hari ini biarkan kosong untuk dicoba
            }
            foreach ($jadwal->where('hari', $d->dayOfWeekIso)->unique('program_id') as $j) {
                foreach ($perProgram[$j->program_id] ?? [] as $s) {
                    if ($d->lt($s->masuk) || ($s->keluar && $d->gte($s->keluar))) {
                        continue;
                    }
                    $acak = mt_rand(0, 1000) / 1000;
                    $status = $acak < $s->rajin ? 'hadir' : ($acak < $s->rajin + (1 - $s->rajin) * 0.55 ? 'izin' : 'alpa');
                    $baris[] = [
                        'tanggal' => $d->toDateString(), 'program_id' => $j->program_id, 'siswa_id' => $s->model->id,
                        'status' => $status, 'user_id' => $j->user_id ?? $admin->id,
                        'created_at' => $d->copy()->setTime(17, 0), 'updated_at' => $d->copy()->setTime(17, 0),
                    ];
                }
            }
        }
        foreach (array_chunk($baris, 500) as $potong) {
            Absensi::insert($potong);
        }
    }

    private function pembayaran(array $siswa, User $admin): void
    {
        $catatan = [null, null, null, 'Tunai', 'Transfer BRI', 'Transfer BSI', 'Tunai', 'Transfer Bank Nagari'];

        foreach ([2, 1, 0] as $mundur) {
            $awalBulan = $this->hariIni->copy()->startOfMonth()->subMonths($mundur);
            $akhirBulan = $awalBulan->copy()->endOfMonth();
            $bulan = $awalBulan->format('Y-m');

            foreach ($siswa as $s) {
                if ($s->masuk->gt($akhirBulan) || ($s->keluar && $s->keluar->lte($awalBulan))) {
                    continue;
                }
                // Bulan ini: sebagian sengaja belum bayar. Bulan lalu: sedikit yang menunggak.
                $peluang = match ($mundur) {
                    0 => 0.15 + $s->tertib * 0.75,
                    1 => 0.80 + $s->tertib * 0.2,
                    default => 0.93 + $s->tertib * 0.07,
                };
                if (mt_rand(0, 1000) / 1000 > $peluang) {
                    continue;
                }

                $batasAkhir = $mundur === 0 ? min($this->hariIni->day, 10) : 10;
                $tgl = $awalBulan->copy()->addDays(mt_rand(0, max(0, $batasAkhir - 1)));
                if ($s->masuk->gt($tgl)) {
                    $tgl = $s->masuk->copy();
                }
                if ($tgl->gt($this->hariIni)) {
                    continue;
                }

                Pembayaran::create([
                    'siswa_id' => $s->model->id,
                    'bulan' => $bulan,
                    'nominal' => $s->model->program->spp,
                    'tanggal_bayar' => $tgl->toDateString(),
                    'keterangan' => $catatan[array_rand($catatan)],
                    'user_id' => $admin->id,
                ]);
            }
        }
    }

    private function kas(array $siswa, User $admin): void
    {
        $awal = $this->hariIni->copy()->startOfMonth()->subMonths(2);
        $catat = function (Carbon $tgl, string $jenis, string $kategori, string $ket, int $nominal) use ($admin) {
            if ($tgl->gt($this->hariIni)) {
                return;
            }
            Kas::create([
                'tanggal' => $tgl->toDateString(), 'jenis' => $jenis, 'kategori' => $kategori,
                'keterangan' => $ket, 'nominal' => $nominal, 'user_id' => $admin->id,
            ]);
        };

        $catat($awal->copy(), 'masuk', 'Saldo Awal', 'Saldo pindahan dari buku kas lama', 3500000);

        for ($m = 0; $m < 3; $m++) {
            $b = $awal->copy()->addMonths($m);
            $nb = nama_bulan($b->month);
            $catat($b->copy(), 'keluar', 'Sewa Tempat', "Sewa ruko bulan {$nb}", 1500000);
            $catat($b->copy()->addDays(2), 'keluar', 'Listrik', 'Token listrik', mt_rand(28, 42) * 10000);
            $catat($b->copy()->addDays(4), 'keluar', 'Internet', "WiFi bulan {$nb}", 300000);
            $catat($b->copy()->addDays(4), 'keluar', 'Air', "PDAM bulan {$nb}", mt_rand(7, 10) * 10000);
            $catat($b->copy()->addDays(mt_rand(6, 12)), 'keluar', 'ATK', collect(['Spidol papan tulis 1 lusin', 'Kertas HVS 2 rim', 'Buku tulis & pensil untuk Calistung', 'Tinta printer'])->random(), mt_rand(8, 16) * 10000);
            $catat($b->copy()->addDays(mt_rand(13, 20)), 'keluar', 'Fotokopi/Modul', 'Fotokopi modul latihan soal', mt_rand(12, 25) * 10000);
            $catat($b->copy()->addDays(14), 'keluar', 'Kebersihan', 'Iuran sampah & kebersihan', 50000);
            $catat($b->copy()->endOfMonth()->subDays(2), 'keluar', 'Honor Tentor', "Honor tentor bulan {$nb}", 4500000);
        }
        $catat($awal->copy()->addMonth()->addDays(17), 'keluar', 'Perawatan', 'Servis kipas angin Ruang 2', 150000);
        $catat($awal->copy()->addDays(21), 'masuk', 'Penjualan Buku/Modul', 'Penjualan modul latihan SMP', 300000);

        // Uang pendaftaran siswa baru
        foreach ($siswa as $s) {
            if ($s->masuk->gte($awal)) {
                $catat($s->masuk->copy(), 'masuk', 'Pendaftaran', 'Pendaftaran '.$s->model->nama, 100000);
            }
        }
    }

    private function rapor(array $siswa, array $tentor): void
    {
        $bimbel = Pengaturan::aktif();
        $kolom = $bimbel->kolomNilai();
        $catatan = [
            'Ananda {n} rajin hadir dan aktif bertanya. Pemahaman materi sudah baik; perlu lebih teliti saat mengerjakan soal cerita.',
            '{n} menunjukkan perkembangan yang baik semester ini. Mohon dukungan Bapak/Ibu untuk membiasakan membaca 15 menit setiap hari di rumah.',
            '{n} cepat memahami konsep baru, namun kadang kurang fokus di akhir sesi. Istirahat yang cukup di rumah akan sangat membantu.',
            'Kehadiran {n} perlu ditingkatkan agar tidak tertinggal materi. Secara umum sikap di kelas baik dan sopan kepada teman.',
            '{n} aktif dan percaya diri saat maju ke depan kelas. Latihan soal di rumah perlu ditambah untuk persiapan ujian sekolah.',
            '{n} sangat tekun dan selalu menyelesaikan tugas tepat waktu. Pertahankan semangat belajarnya!',
            '{n} sudah mulai berani bertanya bila belum paham. Perlu pendampingan saat mengerjakan PR agar lebih percaya diri.',
            'Perkembangan {n} cukup baik. Kerapian tulisan dan ketelitian berhitung masih perlu dilatih bersama di rumah.',
        ];

        foreach ($siswa as $s) {
            if ($s->model->status !== 'aktif') {
                continue;
            }
            $dasar = mt_rand(68, 92);
            $nilai = [];
            foreach ($kolom as $k) {
                $nilai[$k] = max(55, min(100, $dasar + mt_rand(-8, 8)));
            }
            $panggilan = explode(' ', $s->model->nama)[0];
            Rapor::create([
                'siswa_id' => $s->model->id,
                'tahun_ajaran' => $bimbel->tahun_ajaran,
                'semester' => $bimbel->semester,
                'program_id' => $s->model->program_id,
                'nilai' => $nilai,
                'catatan' => str_replace('{n}', $panggilan, $catatan[array_rand($catatan)]),
                'user_id' => $tentor['rina']->id,
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Gambar contoh (dibuat dengan GD supaya tidak perlu file tambahan)
    // ------------------------------------------------------------------

    private function font(): ?string
    {
        $f = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');

        return is_file($f) ? $f : null;
    }

    private function buatLogo(): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $s = 256;
        $img = imagecreatetruecolor($s, $s);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        $hijau = imagecolorallocate($img, 15, 118, 110);
        $kuning = imagecolorallocate($img, 250, 204, 21);
        $putih = imagecolorallocate($img, 255, 255, 255);

        imagefilledellipse($img, 128, 128, 248, 248, $hijau);
        imagefilledellipse($img, 128, 92, 70, 70, $kuning);            // matahari sore
        imagefilledrectangle($img, 60, 128, 196, 136, $hijau);
        // buku terbuka
        imagefilledpolygon($img, [56, 130, 126, 144, 126, 196, 56, 182], $putih);
        imagefilledpolygon($img, [200, 130, 130, 144, 130, 196, 200, 182], $putih);
        if ($font = $this->font()) {
            imagettftext($img, 22, 0, 84, 232, $putih, $font, 'CAHAYA');
        }

        $nama = 'logo-contoh.png';
        @mkdir(public_path('uploads'), 0775, true);
        imagepng($img, public_path('uploads/'.$nama));
        imagedestroy($img);

        return $nama;
    }

    private function buatTandaTangan(): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $img = imagecreatetruecolor(360, 140);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        $tinta = imagecolorallocate($img, 25, 45, 120);
        imagesetthickness($img, 4);

        // Coretan tanda tangan sederhana
        $titik = [];
        for ($x = 30; $x <= 300; $x += 4) {
            $titik[] = [$x, 70 + (int) (28 * sin($x / 14)) - (int) (($x - 30) / 12)];
        }
        for ($i = 1; $i < count($titik); $i++) {
            imageline($img, $titik[$i - 1][0], $titik[$i - 1][1], $titik[$i][0], $titik[$i][1], $tinta);
        }
        imageline($img, 40, 112, 320, 100, $tinta);

        $nama = 'ttd-contoh.png';
        imagepng($img, public_path('uploads/'.$nama));
        imagedestroy($img);

        return $nama;
    }
}
