<?php

namespace Tests\Feature;

use App\Http\Controllers\JadwalController;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kas;
use App\Models\Materi;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\DemoSeeder;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Uji alur utama memakai data contoh (database: bimbel_test). */
class AlurUtamaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DemoSeeder::class;

    private function admin(): User
    {
        return User::where('email', DemoSeeder::ADMIN_EMAIL)->first();
    }

    private function tentor(): User
    {
        return User::where('email', DemoSeeder::TENTOR_EMAIL)->first();
    }

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $program = Program::first();
        $siswa = Siswa::first();
        $jadwal = Jadwal::first();
        $kas = Kas::whereNull('pembayaran_id')->first();

        $halaman = [
            '/', '/siswa', '/siswa?status=keluar', '/siswa/create', '/siswa/pendaftar', '/siswa/pendaftar/'.Pendaftaran::first()->id, "/siswa/{$siswa->id}/edit", '/siswa/import',
            '/jadwal', '/jadwal/rekap', '/jadwal/create', "/jadwal/{$jadwal->id}/edit",
            '/absensi', '/absensi?tanggal='.today()->subDays(1)->toDateString(), "/absensi/{$program->id}", "/absensi/{$program->id}/rekap",
            '/spp', '/spp?tab=sudah', '/spp/bayar', '/spp/kuitansi/'.Pembayaran::first()->no_kuitansi,
            '/kas', '/kas/create?jenis=keluar', "/kas/{$kas->id}/edit",
            '/rapor', "/rapor/{$program->id}/nilai",
            '/pengaturan', '/pengaturan/identitas', '/pengaturan/rapor', '/pengaturan/wa', '/pengaturan/operasional',
            '/pengaturan/program', "/pengaturan/program/{$program->id}/edit", '/pengaturan/ruangan', '/pengaturan/tentor',
            '/pengaturan/tentor/create', '/akun',
        ];
        foreach ($halaman as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
        $this->actingAs($this->admin())->get('/siswa/import/contoh')->assertOk();
    }

    public function test_nama_bimbel_diambil_dari_pengaturan(): void
    {
        $this->actingAs($this->admin())->get('/')->assertSee('Bimbel Cahaya Ilmu');
        $this->put('/pengaturan/identitas', ['nama_bimbel' => 'Bimbel Pelangi'])->assertRedirect();
        $this->get('/')->assertSee('Bimbel Pelangi')->assertDontSee('Bimbel Cahaya Ilmu');
    }

    public function test_tentor_hanya_bisa_menu_tentor(): void
    {
        $tentor = $this->tentor();
        foreach (['/', '/jadwal', '/absensi', '/rapor', '/akun'] as $url) {
            $this->actingAs($tentor)->get($url)->assertOk();
        }
        foreach (['/siswa', '/spp', '/kas', '/pengaturan', '/jadwal/create'] as $url) {
            $this->actingAs($tentor)->get($url)->assertRedirect('/');
        }
        // Kelas yang tidak diajar tentor ini ditolak
        $bukanKelasnya = Program::whereNotIn('id', $tentor->programDiajar())->first();
        $this->actingAs($tentor)->get("/absensi/{$bukanKelasnya->id}")->assertForbidden();
        $this->actingAs($tentor)->get("/rapor/{$bukanKelasnya->id}/nilai")->assertForbidden();
    }

    public function test_jadwal_contoh_punya_bentrok_dan_peringatan_muncul(): void
    {
        $peta = Jadwal::petaBentrok(Jadwal::with(['program', 'tentor', 'ruangan'])->get());
        $this->assertCount(4, $peta); // 2 pasang bentrok = 4 jadwal

        $ahmad = User::where('name', 'Ahmad Fauzi')->first();
        $this->actingAs($this->admin())->post('/jadwal', [
            'hari' => 2, 'jam_mulai' => '18:00', 'jam_selesai' => '19:00',
            'program_id' => Program::first()->id, 'user_id' => $ahmad->id,
        ])->assertSessionHas('peringatan', fn ($p) => str_contains($p, 'BENTROK'));
    }

    public function test_jadwal_beririsan_tampil_berdampingan(): void
    {
        $buat = fn ($id, $mulai, $selesai) => (new Jadwal(['hari' => 3, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai]))->forceFill(['id' => $id]);
        $tata = Jadwal::tataLetak(collect([
            $buat(1, '16:00', '17:30'),
            $buat(2, '16:30', '18:00'),   // beririsan dengan 1
            $buat(3, '14:00', '15:30'),   // berdiri sendiri
        ]), 14 * 60, 20 * 60);

        $per = collect($tata[3])->keyBy(fn ($t) => $t['jadwal']->id);
        $this->assertEquals(50, $per[1]['lebar']);
        $this->assertEquals(50, $per[2]['lebar']);
        $this->assertNotEquals($per[1]['kiri'], $per[2]['kiri']);
        $this->assertEquals(100, $per[3]['lebar']);
        // 16:30 dari rentang 14:00–20:00 = 150/360 menit
        $this->assertEqualsWithDelta(41.667, $per[2]['atas'], 0.01);
        $this->assertEqualsWithDelta(25, $per[2]['tinggi'], 0.01);
    }

    public function test_jam_kosong_ruangan(): void
    {
        $this->assertSame(['15:30–16:00', '17:30–20:00'],
            JadwalController::jamKosong([['14:00', '15:30'], ['16:00', '17:30']], '14:00', '20:00'));
        $this->assertSame([], JadwalController::jamKosong([['14:00', '20:00']], '14:00', '20:00'));
    }

    public function test_bayar_spp_otomatis_masuk_kas_dan_batal_menghapusnya(): void
    {
        $bulan = now()->format('Y-m');
        $siswa = Siswa::belumBayar($bulan)->with('program')->first();
        $this->assertNotNull($siswa, 'Data contoh harus punya siswa yang belum bayar bulan ini');
        $saldo = Kas::saldoTotal();

        $this->actingAs($this->admin())->post('/spp', [
            'siswa_id' => $siswa->id, 'bulan' => $bulan, 'jumlah_bulan' => 2,
            'nominal' => 150000, 'tanggal_bayar' => today()->toDateString(),
        ])->assertSessionHas('wa_kuitansi');

        $this->assertSame(2, Pembayaran::where('siswa_id', $siswa->id)->where('bulan', '>=', $bulan)->count());
        $this->assertSame($saldo + 300000, Kas::saldoTotal());
        $this->assertFalse(Siswa::belumBayar($bulan)->whereKey($siswa->id)->exists());

        $p = Pembayaran::where('siswa_id', $siswa->id)->where('bulan', $bulan)->first();
        $this->delete("/spp/{$p->id}")->assertRedirect();
        $this->assertSame($saldo + 150000, Kas::saldoTotal());
    }

    public function test_kuitansi_spp_satu_untuk_beberapa_bulan_dan_bisa_dibuka_ortu(): void
    {
        $bulan = now()->format('Y-m');
        $bulanDepan = now()->startOfMonth()->addMonth()->format('Y-m');
        $siswa = Siswa::belumBayar($bulan)->with('program')->first();

        $res = $this->actingAs($this->admin())->post('/spp', [
            'siswa_id' => $siswa->id, 'bulan' => $bulan, 'jumlah_bulan' => 2,
            'nominal' => 150000, 'tanggal_bayar' => today()->toDateString(), 'keterangan' => 'Tunai',
        ]);

        // Dua bulan sekaligus = satu nomor kuitansi.
        $nomor = Pembayaran::where('siswa_id', $siswa->id)->whereIn('bulan', [$bulan, $bulanDepan])->pluck('no_kuitansi')->unique();
        $this->assertCount(1, $nomor);
        $nomor = $nomor->first();
        $this->assertMatchesRegularExpression('/^KW-\d{5,}$/', $nomor);
        $res->assertSessionHas('kuitansi', route('spp.kuitansi', $nomor));

        // Pesan WA ke nomor ortu berisi link kuitansi bertanda tangan.
        $wa = session('wa_kuitansi');
        $this->assertStringStartsWith('https://wa.me/'.wa_nomor($siswa->no_wa_ortu).'?text=', $wa);
        $pesan = rawurldecode(substr($wa, strpos($wa, '=') + 1));
        $this->assertStringContainsString('Rp 300.000', $pesan);
        $this->assertMatchesRegularExpression('#/k/'.$nomor.'\?signature=[0-9a-f]+#', $pesan);
        preg_match('#https?://\S+/k/\S+#', $pesan, $cocok);

        $this->get("/spp/kuitansi/{$nomor}")->assertOk()
            ->assertSee($nomor)->assertSee($siswa->nama)->assertSee('Bimbel Cahaya Ilmu')
            ->assertSee('SPP '.bulan_label($bulan))->assertSee('SPP '.bulan_label($bulanDepan))
            ->assertSee('Rp 300.000')->assertSee('Tiga ratus ribu rupiah')->assertSee('Tunai')
            ->assertSee('Kirim ke WA ortu');
        $this->get('/spp?tab=sudah')->assertSee(route('spp.kuitansi', $nomor), false);

        // Orang tua: tanpa login, hanya dengan link bertanda tangan.
        auth()->logout();
        $this->get($cocok[0])->assertOk()->assertSee($siswa->nama)->assertSee('Rp 300.000')->assertDontSee('Kirim ke WA ortu');
        $this->get("/k/{$nomor}")->assertForbidden();
        $this->get("/spp/kuitansi/{$nomor}")->assertRedirect('/masuk');

        // Pembayaran dibatalkan semua → kuitansi tidak bisa dibuka lagi.
        Pembayaran::where('no_kuitansi', $nomor)->get()->each->delete();
        $this->get($cocok[0])->assertNotFound();
    }

    public function test_pembayaran_tanpa_nomor_mendapat_kuitansi_sendiri(): void
    {
        $p = Pembayaran::create([
            'siswa_id' => Siswa::first()->id, 'bulan' => '2020-01', 'nominal' => 1000, 'tanggal_bayar' => '2020-01-05',
        ]);
        $this->assertSame('KW-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT), $p->fresh()->no_kuitansi);
        $this->assertSame(1000, (int) $p->kas()->value('nominal')); // Kas tetap tercatat
    }

    public function test_terbilang(): void
    {
        $this->assertSame('nol', terbilang(0));
        $this->assertSame('sebelas', terbilang(11));
        $this->assertSame('tujuh belas', terbilang(17));
        $this->assertSame('seratus lima puluh ribu', terbilang(150000));
        $this->assertSame('seribu dua ratus lima', terbilang(1205));
        $this->assertSame('satu juta tujuh ratus lima puluh ribu', terbilang(1750000));
        $this->assertSame('dua ratus sebelas ribu seratus', terbilang(211100));
    }

    public function test_tentor_mencatat_materi_bersama_absensi(): void
    {
        $tentor = $this->tentor();
        $program = Program::whereIn('id', $tentor->programDiajar())->first();
        $siswa = $program->siswaAktif()->pluck('id')->all();
        // Pertemuan terakhir sebelum hari ini sesuai jadwal kelas ini.
        $hariJadwal = $program->jadwals()->pluck('hari')->all();
        $t = today()->subDay();
        while (! in_array($t->dayOfWeekIso, $hariJadwal, true)) {
            $t->subDay();
        }
        $lusa = $t->toDateString();
        $kemarin = today()->toDateString();
        Materi::where('program_id', $program->id)->delete();

        $this->actingAs($tentor)->post("/absensi/{$program->id}", [
            'tanggal' => $lusa, 'siswa' => $siswa, 'materi' => "Perkalian 6–10,\nsampai hal. 24.",
        ])->assertRedirect()->assertSessionHas('wa_materi', fn ($link) => str_starts_with($link, 'https://wa.me/?text='));

        $m = Materi::where('program_id', $program->id)->sole();
        $this->assertSame("Perkalian 6–10,\nsampai hal. 24.", $m->isi);
        $this->assertSame($tentor->id, $m->user_id);
        $this->assertStringContainsString($program->nama, rawurldecode(session('wa_materi')));

        // Pertemuan berikutnya: materi lalu tampil supaya tentor tahu lanjut dari mana.
        $this->get("/absensi/{$program->id}?tanggal={$kemarin}")->assertOk()
            ->assertSee('Pertemuan lalu')->assertSee('sampai hal. 24.');
        $this->get("/absensi?tanggal={$lusa}")->assertSee('Info materi');
        $this->get("/absensi/{$program->id}/rekap?bulan=".substr($lusa, 0, 7))->assertSee('Materi yang sudah disampaikan')->assertSee('sampai hal. 24.');

        // Disimpan ulang: diperbarui, bukan dobel. Dikosongkan: dihapus.
        $this->post("/absensi/{$program->id}", ['tanggal' => $lusa, 'siswa' => $siswa, 'materi' => 'Pembagian, sampai hal. 30.']);
        $this->assertSame('Pembagian, sampai hal. 30.', Materi::where('program_id', $program->id)->sole()->isi);
        $this->post("/absensi/{$program->id}", ['tanggal' => $lusa, 'siswa' => $siswa, 'materi' => ''])->assertSessionMissing('wa_materi');
        $this->assertFalse(Materi::where('program_id', $program->id)->exists());

        // Form lama tanpa kotak materi tidak menghapus catatan.
        Materi::create(['tanggal' => $lusa, 'program_id' => $program->id, 'isi' => 'Tetap ada']);
        $this->post("/absensi/{$program->id}", ['tanggal' => $lusa, 'siswa' => $siswa]);
        $this->assertTrue(Materi::where('isi', 'Tetap ada')->exists());
    }

    public function test_link_wa_tagihan_memakai_template(): void
    {
        $this->actingAs($this->admin())->get('/spp')->assertOk()->assertSee('https://wa.me/62', false);
    }

    public function test_tentor_mengisi_absensi(): void
    {
        $tentor = $this->tentor();
        $program = Program::whereIn('id', $tentor->programDiajar())->first();
        $siswa = $program->siswaAktif()->get();
        $tanggal = today()->subDays(1)->toDateString();

        $this->actingAs($tentor)->post("/absensi/{$program->id}", [
            'tanggal' => $tanggal,
            'siswa' => $siswa->pluck('id')->all(),
            'hadir' => [$siswa[0]->id => $siswa[0]->id],
            'izin' => [$siswa[1]->id => $siswa[1]->id],
        ])->assertRedirect();

        $status = Absensi::where('program_id', $program->id)->whereDate('tanggal', $tanggal)->pluck('status', 'siswa_id');
        $this->assertSame('hadir', $status[$siswa[0]->id]);
        $this->assertSame('izin', $status[$siswa[1]->id]);
        $this->assertSame('alpa', $status[$siswa[2]->id]);

        $this->actingAs($tentor)->post("/absensi/{$program->id}", [
            'tanggal' => today()->addDay()->toDateString(), 'siswa' => [],
        ])->assertSessionHasErrors('tanggal');
    }

    public function test_isi_nilai_dan_cetak_pdf_rapor(): void
    {
        $program = Program::first();
        $siswa = $program->siswaAktif()->first();

        $this->actingAs($this->admin())->post("/rapor/{$program->id}/nilai", [
            'nilai' => [$siswa->id => [0 => 95, 1 => 88]],
            'catatan' => [$siswa->id => 'Hebat sekali.'],
        ])->assertRedirect();
        $rapor = Rapor::where('siswa_id', $siswa->id)->first();
        $this->assertSame(95, $rapor->nilai['Pemahaman Materi']);
        $this->assertSame('Hebat sekali.', $rapor->catatan);

        $res = $this->get("/rapor/{$program->id}/cetak")->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        // 1 halaman per siswa
        $this->assertSame($program->siswaAktif()->count(), preg_match_all('/\/Type\s*\/Page[^s]/', $res->getContent()));

        $this->get(URL::signedRoute('rapor.publik', ['siswa' => $siswa->id, 'ta' => '2026/2027', 'sem' => 'Ganjil']))->assertOk();
        auth()->logout();
        $this->get("/r/{$siswa->id}?ta=2026/2027&sem=Ganjil")->assertForbidden(); // tanpa tanda tangan
    }

    public function test_cetak_rapor_per_siswa(): void
    {
        $program = Program::first();
        $siswa = $program->siswaAktif()->first();

        $this->actingAs($this->admin())->get('/rapor')->assertOk()
            ->assertSee('Cetak per siswa')->assertSee(route('rapor.siswa', $siswa), false);

        $res = $this->get("/rapor/siswa/{$siswa->id}")->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page[^s]/', $res->getContent()));
    }

    /**
     * Tanda tangan harus benar-benar tercetak di dalam halaman dan tidak tertimpa isi,
     * juga saat kolom nilai maksimal (12) dan catatan tentor penuh (500 huruf).
     */
    public function test_tanda_tangan_rapor_tercetak_di_dalam_halaman(): void
    {
        $siswa = Siswa::where('status', 'aktif')->with('program')->first();
        $bimbel = Pengaturan::aktif();

        foreach ([5, 7, 8, 12] as $jumlah) {
            $kolom = array_map(fn ($i) => "Aspek penilaian nomor $i", range(1, $jumlah));
            $rapor = new Rapor(['nilai' => array_fill_keys($kolom, 88), 'catatan' => str_repeat('Ananda aktif dan rajin di kelas. ', 15)]);
            $html = view('rapor.pdf', [
                'siswas' => collect([$siswa]), 'rapor' => collect([$siswa->id => $rapor]), 'kehadiran' => collect(),
                'kolom' => $kolom, 'tahunAjaran' => $bimbel->tahun_ajaran, 'semester' => $bimbel->semester,
                'logo' => null, 'ttd' => null,
            ])->render();

            $posisi = [];
            $dompdf = new Dompdf;
            $dompdf->setCallbacks([['event' => 'end_frame', 'f' => function ($frame) use (&$posisi) {
                $node = $frame->get_node();
                $kelas = $node instanceof \DOMElement ? $node->getAttribute('class') : '';
                [, $y] = $frame->get_position();
                $bawah = $y + $frame->get_margin_height();
                if (str_starts_with($kelas, 'halaman')) {
                    $posisi['halaman'] = $bawah;
                } elseif ($kelas === 'catatan') {
                    $posisi['catatan'] = $bawah;
                } elseif ($kelas === 'ttd') {
                    $posisi['ttd_atas'] = $y;
                    $posisi['ttd_bawah'] = $bawah;
                }
            }]]);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('a4', 'portrait');
            $dompdf->render();

            $this->assertSame(1, $dompdf->getCanvas()->get_page_count(), "$jumlah kolom: harus 1 halaman");
            $this->assertLessThanOrEqual($posisi['halaman'], $posisi['ttd_bawah'], "$jumlah kolom: tanda tangan keluar halaman");
            $this->assertLessThan($posisi['ttd_atas'], $posisi['catatan'], "$jumlah kolom: catatan menabrak tanda tangan");
        }
    }

    public function test_pdf_gagal_tampil_penjelasan_bukan_halaman_kosong(): void
    {
        Pdf::shouldReceive('loadView')->andThrow(new \RuntimeException('Contoh kesalahan dompdf'));
        $siswa = Siswa::where('status', 'aktif')->first();

        $this->actingAs($this->admin())->get("/rapor/siswa/{$siswa->id}")
            ->assertStatus(500)->assertSee('Rapor belum bisa dicetak')->assertSee('Contoh kesalahan dompdf');
    }

    public function test_import_siswa_dari_excel(): void
    {
        $sheet = (new Spreadsheet)->getActiveSheet();
        $sheet->fromArray([
            ['No', 'Nama Siswa', 'Kelas', 'No HP Ortu', 'Tgl Masuk'],
            [1, 'Budi Santoso', 'Calistung', '6281299998888', '01/08/2025'],
            [2, 'Citra Kirana', 'Kelas Tahfiz', 81377776666, ''],
            [3, 'Tanpa Nomor', 'Calistung', '', ''],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($sheet->getParent()))->save($file);

        $this->actingAs($this->admin())->post('/siswa/import', [
            'berkas' => new UploadedFile($file, 'siswa.xlsx', null, null, true),
        ])->assertOk()->assertSee('2 siswa')->assertSee('Kelas Tahfiz');

        $budi = Siswa::where('nama', 'Budi Santoso')->first();
        $this->assertSame('081299998888', $budi->no_wa_ortu);
        $this->assertSame('2025-08-01', $budi->tanggal_masuk->toDateString());
        $this->assertSame('081377776666', Siswa::where('nama', 'Citra Kirana')->value('no_wa_ortu'));
        $this->assertTrue(Program::where('nama', 'Kelas Tahfiz')->exists());
    }

    public function test_orang_tua_mendaftar_online_lalu_admin_menerima(): void
    {
        $program = Program::first();

        // Tanpa login: formulir bisa dibuka dan memakai nama bimbel dari pengaturan.
        $this->get('/daftar')->assertOk()->assertSee(Pengaturan::aktif()->nama_bimbel)->assertSee($program->nama);
        $this->post('/daftar', ['nama' => 'Anak Baru'])->assertSessionHasErrors('no_wa_ortu');

        $isian = [
            'nama' => 'Anak Baru', 'no_wa_ortu' => '+62 812-7777-6666', 'program_id' => $program->id,
            'nama_ortu' => 'Ibu Wati', 'sekolah' => 'SDN 3, kelas 2', 'tanggal_lahir' => '2018-05-17',
            'alamat' => 'Jl. Kenanga 5', 'catatan' => 'Suka menggambar',
        ];
        $this->post('/daftar', $isian)->assertRedirect('/daftar/terkirim');
        $this->get('/daftar/terkirim')->assertOk()->assertSee('Anak Baru');
        $this->post('/daftar', $isian); // terkirim dua kali → tetap satu data
        $p = Pendaftaran::where('nama', 'Anak Baru')->sole();
        $this->assertSame('081277776666', $p->no_wa_ortu);

        // Robot spam yang mengisi kolom jebakan tidak tersimpan.
        $this->post('/daftar', ['nama' => 'Spam', 'no_wa_ortu' => '081200000000', 'situs' => 'http://spam'])->assertRedirect();
        $this->assertFalse(Pendaftaran::where('nama', 'Spam')->exists());

        // Admin melihat pendaftar di beranda & Data Siswa, lalu menerima.
        $admin = $this->admin();
        $this->actingAs($admin)->get('/')->assertSee('pendaftar baru');
        $this->get('/siswa/pendaftar')->assertOk()->assertSee('Anak Baru')->assertSee(route('daftar'));
        $this->get("/siswa/pendaftar/{$p->id}")->assertOk()->assertSee('Ibu Wati')->assertSee('17 Mei 2018');

        $this->post("/siswa/pendaftar/{$p->id}", [
            'nama' => 'Anak Baru', 'no_wa_ortu' => $p->no_wa_ortu, 'program_id' => $program->id,
            'tanggal_masuk' => today()->toDateString(), 'catatan' => $p->catatanSiswa(),
        ])->assertRedirect('/siswa/pendaftar');

        $siswa = Siswa::where('nama', 'Anak Baru')->sole();
        $this->assertSame('aktif', $siswa->status);
        $this->assertSame($program->id, $siswa->program_id);
        $this->assertStringContainsString('Orang tua: Ibu Wati', $siswa->catatan);
        $this->assertFalse(Pendaftaran::whereKey($p->id)->exists());

        // Tentor tidak boleh membuka daftar pendaftar.
        $this->actingAs($this->tentor())->get('/siswa/pendaftar')->assertRedirect('/');
    }

    public function test_tambah_siswa_hanya_wajib_nama_dan_wa(): void
    {
        $this->actingAs($this->admin())->post('/siswa', ['nama' => 'Siswa Baru'])->assertSessionHasErrors('no_wa_ortu');
        $this->post('/siswa', ['nama' => 'Siswa Baru', 'no_wa_ortu' => '0812 1111 2222'])->assertRedirect('/siswa');
        $this->assertSame('081211112222', Siswa::where('nama', 'Siswa Baru')->value('no_wa_ortu'));
    }
}
