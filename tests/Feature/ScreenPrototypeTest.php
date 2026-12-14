<?php

namespace Tests\Feature;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Support\Demo\BookingFixture;
use App\Support\Demo\PortalFixture;
use App\Support\Demo\ScheduleFixture;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ScreenPrototypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_prototypes_are_hidden_outside_local_environment(): void
    {
        $this->get('/dev/screens/schedule')->assertNotFound();
        $this->get('/dev/screens/booking/create')->assertNotFound();
        $this->get('/dev/screens/bookings')->assertNotFound();
        $this->get('/dev/screens/today')->assertNotFound();
        $this->get('/dev/screens/approvals')->assertNotFound();
        $this->get('/dev/screens/tv')->assertNotFound();
        $this->get('/dev/screens/portal')->assertNotFound();
        $this->get('/dev/screens/portal/slots')->assertNotFound();
        $this->get('/dev/screens/portal/book')->assertNotFound();
        $this->get('/dev/screens/bookings/K7M2QX9A')->assertNotFound();
        $this->get('/dev/screens/bookings/K7M2QX9A/invoice')->assertNotFound();
        $this->get('/dev/screens/portal/tiket/PC8N2QWE')->assertNotFound();
        $this->get('/dev/screens/portal/invoice/PC8N2QWE')->assertNotFound();
        $this->get('/dev/screens/portal/masuk')->assertNotFound();
        $this->get('/dev/screens/portal/daftar')->assertNotFound();
        $this->get('/dev/screens/portal/ubah/PC8N2QWE')->assertNotFound();
    }

    public function test_array_query_values_do_not_cause_server_errors(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/bookings?payment[]=x&q[]=y')->assertOk();
        $this->get('/dev/screens/schedule?date[]=x&court[]=1&view[]=week')->assertOk();
        $this->get('/dev/screens/approvals?id[]=1')->assertOk();
        $this->get('/dev/screens/tv?at[]=10.00')->assertOk();
        $this->get('/dev/screens/portal/book?start[]=10.00&court[]=1')->assertOk();
    }

    public function test_cancelled_bookings_have_no_payment_status_and_outstanding_matches_dashboard(): void
    {
        $this->app['env'] = 'local';
        $all = BookingFixture::all(CarbonImmutable::now());

        foreach ($all as $b) {
            $b['status']->isActive()
                ? $this->assertNotNull($b['payment'])
                : $this->assertNull($b['payment'], 'Booking batal/reschedule tidak boleh tampil Lunas (BR-28).');
        }

        $outstanding = array_filter($all, [BookingFixture::class, 'isOutstanding']);
        $this->get('/dev/screens/bookings?payment=outstanding')
            ->assertOk()
            ->assertSee(count($outstanding).' booking');
        $this->get('/dev/screens/today')
            ->assertOk()
            ->assertSee('payment=outstanding', false);
    }

    public function test_tv_screen_shows_short_names_and_no_private_data(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev/screens/tv?at=10.00')
            ->assertOk()
            ->assertSee('data-theme="dark" data-theme-locked', false)
            ->assertSee('<meta http-equiv="refresh" content="60">', false)
            ->assertSee('Jadwal berikutnya')
            ->assertSee('data-frozen', false)
            ->getContent();

        // Nama lengkap pemain tidak boleh tampil di layar publik (A-014); hanya bentuk "Budi S.".
        foreach (ScheduleFixture::players() as $player) {
            $this->assertStringNotContainsString($player, $html);
        }
        $this->assertStringNotContainsString('Lunas', $html);
        $this->assertStringNotContainsString('wa.me', $html);
        $this->assertSame(4, substr_count($html, 'gg-court-strip w-3!'));

        // Ringkasan court dan bar progres hanya untuk court yang sedang dipakai; tidak ada hitung mundur, cuaca, atau pengumuman (OQ-40, OQ-41).
        $this->assertMatchesRegularExpression('/\d court dipakai · \d siap dimainkan/', $html);
        $this->assertLessThanOrEqual(4, substr_count($html, 'role="progressbar"'));
        $this->assertStringNotContainsString('Cuaca', $html);

        $this->get('/dev/screens/tv?at=23.00&lang=en')->assertOk()->assertSee('Outside opening hours')->assertDontSee('ready to play');
        $this->get('/dev/screens/tv?at=%3Cb%3E')->assertOk()->assertDontSee('data-frozen', false);
    }

    public function test_portal_bookings_show_status_specific_guidance(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/portal')
            ->assertOk()
            ->assertSee('Menunggu approval')
            ->assertSee('Alasan penolakan:')
            ->assertSee('Batas perubahan dan pembatalan (H-1) sudah lewat.')
            ->assertSee('pukul 23.59')
            ->assertSee('D-050')
            ->assertDontSee('menunggu OQ-30')
            ->assertSee('data-dialog-open="cancel-PC8N2QWE"', false)
            ->assertDontSee('data-dialog-open="cancel-PD5R9TYB"', false);

        // Dikelompokkan: mendatang (menunggu/disetujui, tanggal terdekat dulu) lalu riwayat; catatan batas H-1 hanya sekali.
        $html = $this->get('/dev/screens/portal')->assertOk()->assertSeeInOrder(['Mendatang', 'Riwayat'])->getContent();
        $this->assertSame(1, substr_count($html, 'Batas pelanggan: 23.59'));
        $order = array_map(fn ($c) => strpos($html, 'id="pb-'.$c.'"'), ['PD5R9TYB', 'PC8N2QWE', 'PB3K7MXA', 'PE4W6ZKD', 'PF7H3LMC', 'PG2J8NPA']);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->get('/dev/screens/portal?lang=en')->assertOk()->assertSeeInOrder(['Upcoming', 'History']);
    }

    public function test_portal_ticket_is_customer_facing_and_only_for_approved_bookings(): void
    {
        $this->app['env'] = 'local';

        // Booking disetujui (sewa court): tiket memakai komponen yang sama dengan invoice admin, tema terang terkunci.
        $html = $this->get('/dev/screens/portal/tiket/PC8N2QWE')
            ->assertOk()
            ->assertSee('PC8N2QWE')
            ->assertSee('Pelanggan contoh')
            ->assertSee('Terima kasih sudah bermain')
            // Baru dibayar sebagian (contoh): masih ada sisa tagihan, jadi rekening tujuan tampil.
            ->assertSee('Rekening tujuan resmi diambil dari Pengaturan')
            ->assertSee('data-theme="light" data-theme-locked', false)
            ->assertSee('Booking saya')
            ->getContent();

        // Tanpa fitur staf: tidak ada tautan ke layar admin dan tidak ada tombol bagikan WhatsApp (SR-28).
        $this->assertStringNotContainsString('/dev/screens/bookings', $html);
        $this->assertStringNotContainsString('Bagikan ke WhatsApp', $html);
        $this->assertStringNotContainsString('wa.me', $html);

        // Booking coaching: coach belum diketahui, jadi baris tidak menulis "Tanpa coach".
        // Sudah lunas: tidak ada permintaan transfer lagi.
        $this->get('/dev/screens/portal/tiket/PD5R9TYB')->assertOk()->assertDontSee('Tanpa coach')->assertDontSee('Rekening tujuan resmi diambil dari Pengaturan');

        // Menunggu, ditolak, kedaluwarsa, dibatalkan, tak dikenal, atau kode salah: belum ada tiket.
        foreach (['PB3K7MXA', 'PE4W6ZKD', 'PF7H3LMC', 'PG2J8NPA', 'ZZZZZZZZ'] as $code) {
            $this->get("/dev/screens/portal/tiket/{$code}")->assertNotFound();
        }
        $this->get('/dev/screens/portal/tiket/bad')->assertNotFound();

        $this->get('/dev/screens/portal/tiket/PC8N2QWE?lang=en')->assertOk()->assertSee('Sample customer')->assertSee('My bookings');
    }

    public function test_portal_bookings_link_to_the_ticket_only_for_approved_ones(): void
    {
        $this->app['env'] = 'local';
        $html = $this->get('/dev/screens/portal')->assertOk()->getContent();

        $this->assertStringContainsString('/dev/screens/portal/tiket/PC8N2QWE', $html);
        $this->assertStringContainsString('/dev/screens/portal/tiket/PD5R9TYB', $html);
        foreach (['PB3K7MXA', 'PE4W6ZKD', 'PF7H3LMC', 'PG2J8NPA'] as $code) {
            $this->assertStringNotContainsString("/dev/screens/portal/tiket/{$code}", $html);
        }
    }

    public function test_portal_invoice_shows_payment_history_and_outstanding_balance(): void
    {
        $this->app['env'] = 'local';

        // Sewa court baru DP: sisa tagihan, rekening tujuan, dan catatan OQ-31.
        $html = $this->get('/dev/screens/portal/invoice/PC8N2QWE')
            ->assertOk()
            ->assertSee('Riwayat pembayaran')
            ->assertSee('TRANSFER')
            ->assertSee('Sisa tagihan Rp')
            ->assertSee('OQ-31')
            ->assertSee('Rekening tujuan resmi diambil dari Pengaturan')
            ->assertSee('data-theme="light" data-theme-locked', false)
            ->getContent();
        $this->assertStringNotContainsString('/dev/screens/bookings', $html);
        $this->assertStringNotContainsString('Bagikan ke WhatsApp', $html);

        // Coaching lunas: tidak ada sisa, tidak ada rekening.
        $this->get('/dev/screens/portal/invoice/PD5R9TYB')->assertOk()
            ->assertSee('Tagihan sudah lunas.')
            ->assertDontSee('Rekening tujuan resmi diambil dari Pengaturan');

        foreach (['PB3K7MXA', 'PE4W6ZKD', 'PF7H3LMC', 'PG2J8NPA', 'ZZZZZZZZ'] as $code) {
            $this->get("/dev/screens/portal/invoice/{$code}")->assertNotFound();
        }
        $this->get('/dev/screens/portal/invoice/bad')->assertNotFound();

        $this->get('/dev/screens/portal/invoice/PC8N2QWE?lang=en')->assertOk()->assertSee('Payment history')->assertSee('Outstanding IDR');

        // Tautan silang di Booking saya dan di tiket.
        $this->get('/dev/screens/portal')->assertSee('/dev/screens/portal/invoice/PC8N2QWE', false)->assertDontSee('/dev/screens/portal/invoice/PB3K7MXA', false);
        $this->get('/dev/screens/portal/tiket/PC8N2QWE')->assertSee('/dev/screens/portal/invoice/PC8N2QWE', false);
    }

    public function test_portal_login_uses_generic_errors_and_guest_shell(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev/screens/portal/masuk')->assertOk()
            ->assertSee('Masuk')
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('data-password-toggle="pl-password"', false)
            ->assertSee('OQ-35')
            // Tamu: tanpa tab Pilih jadwal / Booking saya dan tanpa tautan ke area staf (SR-28).
            ->assertDontSee('Pilih jadwal')
            ->assertDontSee('role="alert"', false)
            ->getContent();
        $this->assertStringNotContainsString('/app/', $html);
        $this->assertStringNotContainsString('/login', $html);

        // Satu pesan generik untuk akun tak dikenal dan password salah; terhubung ke kolom lewat aria-describedby.
        $this->get('/dev/screens/portal/masuk?demo=error')->assertOk()
            ->assertSee('Nomor WhatsApp, email, atau password salah.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-describedby="pl-error"', false)
            ->assertSee('aria-invalid="true"', false);

        $this->get('/dev/screens/portal/masuk?demo=throttle')->assertOk()->assertSee('Terlalu banyak percobaan. Coba lagi dalam 42 detik.');
        $this->get('/dev/screens/portal/masuk?demo[]=error')->assertOk()->assertDontSee('role="alert"', false);
        $this->get('/dev/screens/portal/masuk?demo=bukan-keadaan')->assertOk()->assertDontSee('role="alert"', false);
        $this->get('/dev/screens/portal/masuk?lang=en&demo=error')->assertOk()->assertSee('Sign in')->assertSee('Incorrect WhatsApp number, email, or password.');
    }

    public function test_portal_register_collects_only_minimum_data_and_shows_field_errors(): void
    {
        $this->app['env'] = 'local';

        // D-047: hanya nama dan nomor WhatsApp (plus password); tidak ada domisili, tanggal lahir, atau email.
        $html = $this->get('/dev/screens/portal/daftar')->assertOk()
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('minlength="8"', false)
            ->assertSee('data-password-toggle="pr-password"', false)
            ->assertSee('Yang dikumpulkan hanya nama dan nomor WhatsApp')
            ->assertSee('OQ-29')
            ->assertDontSee('Pilih jadwal')
            ->getContent();
        foreach (['domisili', 'Tanggal lahir', 'type="email"'] as $absent) {
            $this->assertStringNotContainsString($absent, $html);
        }
        $this->assertSame(0, substr_count($html, 'aria-invalid'));

        // Keadaan tidak valid: pesan per kolom terhubung lewat aria-invalid dan id galat.
        $bad = $this->get('/dev/screens/portal/daftar?demo=invalid')->assertOk()
            ->assertSee('Nama wajib diisi.')
            ->assertSee('Nomor WhatsApp tidak valid')
            ->assertSee('Password minimal 8 karakter.')
            ->getContent();
        $this->assertSame(3, substr_count($bad, 'aria-invalid="true"'));
        $this->assertStringContainsString('id="pr-name-error"', $bad);
        $this->assertStringContainsString('id="pr-wa-error"', $bad);
        $this->assertStringContainsString('id="pr-password-error"', $bad);

        $this->get('/dev/screens/portal/daftar?lang=en&demo=invalid')->assertOk()->assertSee('Register')->assertSee('The password must be at least 8 characters.');
    }

    public function test_portal_reschedule_picks_a_free_slot_before_the_deadline_and_locks_after_it(): void
    {
        $this->app['env'] = 'local';

        // Booking disetujui dan belum lewat H-1: pilih tanggal, court, dan jam kosong dengan durasi tetap.
        $html = $this->get('/dev/screens/portal/ubah/PC8N2QWE')->assertOk()
            ->assertSee('Jadwal sekarang')
            ->assertSee('Jam mulai baru')
            ->assertSee('pukul 23.59')
            ->assertSee('Durasi tetap 1 jam')
            ->assertSee('D-052')
            ->assertSee('OQ-51')
            ->assertSee('Pilih jam mulai baru dulu.')
            ->getContent();
        $this->assertStringNotContainsString('/dev/screens/bookings', $html);
        $this->assertStringNotContainsString('Alasan', $html);

        // Tombol konfirmasi nonaktif sampai jam dipilih; jam yang dipilih dari daftar tampil di ringkasan.
        $this->assertMatchesRegularExpression('/<button[^>]*\bdisabled\b[^>]*>(?:(?!<\/button>).)*Ubah jadwal/s', $html);
        $this->assertSame(1, preg_match('/ubah\/PC8N2QWE\?[^"]*?start=(\d{2}\.\d{2})/', $html, $m), 'Harus ada minimal satu jam kosong.');
        $picked = $this->get('/dev/screens/portal/ubah/PC8N2QWE?start='.$m[1])->assertOk()->getContent();
        $this->assertStringContainsString($m[1].'–', $picked);
        $this->assertStringNotContainsString('Pilih jam mulai baru dulu.', $picked);

        // Jam yang tidak ada di daftar, berbentuk array, atau court/tanggal buruk tidak menyebabkan galat dan tidak memilih apa pun.
        $this->get('/dev/screens/portal/ubah/PC8N2QWE?start=03.00')->assertOk()->assertSee('Pilih jam mulai baru dulu.');
        $this->get('/dev/screens/portal/ubah/PC8N2QWE?start[]=17.00&court[]=1&date[]=x')->assertOk()->assertSee('Pilih jam mulai baru dulu.');
        $this->get('/dev/screens/portal/ubah/PC8N2QWE?date=2099-01-01&court=99')->assertOk();

        // Batas H-1 sudah lewat (sesi hari ini): formulir dikunci, hanya admin yang dapat mengubah (D-050, D-051).
        $this->get('/dev/screens/portal/ubah/PD5R9TYB')->assertOk()
            ->assertSee('Batas perubahan dan pembatalan (H-1) sudah lewat.')
            ->assertSee('hanya admin yang dapat mengubah jadwal')
            ->assertDontSee('Jam mulai baru');

        // Belum ada hak ubah untuk booking yang bukan berstatus disetujui, dan kode salah.
        foreach (['PB3K7MXA', 'PE4W6ZKD', 'PF7H3LMC', 'PG2J8NPA', 'ZZZZZZZZ'] as $code) {
            $this->get("/dev/screens/portal/ubah/{$code}")->assertNotFound();
        }
        $this->get('/dev/screens/portal/ubah/bad')->assertNotFound();

        $this->get('/dev/screens/portal/ubah/PC8N2QWE?lang=en')->assertOk()->assertSee('Change schedule')->assertSee('New start time')->assertSee('11:59 pm');

        // Tautan hanya pada booking yang masih bisa diubah.
        $list = $this->get('/dev/screens/portal')->assertOk()->getContent();
        $this->assertStringContainsString('/dev/screens/portal/ubah/PC8N2QWE', $list);
        $this->assertStringNotContainsString('/dev/screens/portal/ubah/PD5R9TYB', $list);
    }

    public function test_portal_slots_list_only_free_times_without_names(): void
    {
        $this->app['env'] = 'local';
        $now = CarbonImmutable::now();
        $date = $now->startOfDay()->addDay();
        $free = PortalFixture::freeStarts($date, $now)[2];
        $this->assertNotEmpty($free);

        $html = $this->get('/dev/screens/portal/slots?date='.$date->toDateString().'&court=2')->assertOk()->getContent();
        foreach (ScheduleFixture::players() as $player) {
            $this->assertStringNotContainsString($player, $html);
        }
        $this->assertSame(count($free), substr_count($html, 'aria-label="Pilih pukul '));

        // Tanggal di luar rentang navigator jatuh ke hari ini; court Off-Court tidak bisa dipilih.
        $this->get('/dev/screens/portal/slots?date=2020-01-01&court=5')
            ->assertOk()
            ->assertSee('aria-current="date"', false)
            ->assertDontSee('Off-Court');
    }

    public function test_portal_slots_show_free_counts_per_day_and_court_and_the_nearest_free_time(): void
    {
        $this->app['env'] = 'local';
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();
        $courtId = 1;

        // Tiap tanggal menulis jumlah jam mulai kosong (atau "Penuh") untuk court terpilih; angka sama dengan data.
        $html = $this->get('/dev/screens/portal/slots?court='.$courtId)->assertOk()->getContent();
        for ($i = 0; $i < 7; $i++) {
            $n = count(PortalFixture::freeStarts($today->addDays($i), $now)[$courtId] ?? []);
            $label = $n > 0 ? "{$n} jam mulai kosong" : 'Penuh';
            $this->assertStringContainsString($label, $html, "Tanggal ke-{$i} harus menulis ketersediaannya.");
        }
        // Chip court ikut menulis jumlah pada tanggal terpilih.
        foreach (PortalFixture::freeStarts($today, $now) as $id => $times) {
            $this->assertStringContainsString('Court '.$id.', '.(count($times) > 0 ? count($times).' jam mulai kosong' : 'Penuh'), $html);
        }
        // Tidak ada nama pemain dan strip tanggal menghormati padding saat snap.
        $this->assertStringContainsString('scroll-px-4', $html);

        // Keadaan kosong menawarkan jam kosong terdekat bila ada kombinasi tanggal dan court yang kosong.
        $emptyCombo = null;
        for ($i = 0; $i < 7 && $emptyCombo === null; $i++) {
            foreach (PortalFixture::freeStarts($today->addDays($i), $now) as $id => $times) {
                if ($times === []) {
                    $emptyCombo = [$today->addDays($i)->toDateString(), $id];
                    break;
                }
            }
        }
        if ($emptyCombo === null) {
            $this->assertStringNotContainsString('Jam kosong terdekat', $html);

            return;
        }
        $empty = $this->get('/dev/screens/portal/slots?date='.$emptyCombo[0].'&court='.$emptyCombo[1])->assertOk()
            ->assertSee('Tidak ada jam kosong di court ini');
        $anyFree = false;
        for ($i = 0; $i < 7; $i++) {
            if (array_filter(PortalFixture::freeStarts($today->addDays($i), $now))) {
                $anyFree = true;
            }
        }
        $anyFree ? $empty->assertSee('Jam kosong terdekat') : $empty->assertDontSee('Jam kosong terdekat');
    }

    public function test_portal_slots_offer_the_nearest_free_time_when_today_is_over(): void
    {
        $this->app['env'] = 'local';
        // Pukul 21.30 tidak ada lagi jam mulai kosong hari ini (blok 60 menit, tutup 22.00): semua court kosong.
        Carbon::setTestNow(Carbon::parse('2026-11-20 21:30:00'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-20 21:30:00'));

        try {
            $html = $this->get('/dev/screens/portal/slots?date=2026-11-20&court=1')->assertOk()
                ->assertSee('Tidak ada jam kosong di court ini')
                ->assertSee('Jam kosong terdekat:')
                ->assertSee('Penuh')
                ->getContent();

            // Tautan menuju tanggal berikutnya dan memuat court serta tanggal yang kosong.
            $this->assertSame(1, preg_match('/portal\/slots\?[^"]*date=(2026-11-2[1-6])[^"]*court=(\d)[^"]*"[^>]*>\s*(?:<svg.*?<\/svg>\s*)?<span>Jam kosong terdekat/s', $html, $m));
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    public function test_portal_booking_form_requires_valid_free_slot_and_proof(): void
    {
        $this->app['env'] = 'local';
        $now = CarbonImmutable::now();
        $date = $now->startOfDay()->addDay();
        $start = PortalFixture::freeStarts($date, $now)[1][0];

        $this->get('/dev/screens/portal/book?date='.$date->toDateString().'&court=1&start='.$start)
            ->assertOk()
            ->assertSee('accept="image/*,application/pdf"', false)
            ->assertSee('data-proof-submit', false)
            ->assertSee('Dihitung server')
            ->assertSee('OQ-29')
            // Total tidak diketahui sebelum transfer: catatan OQ-52, tanpa angka harga di klien (SR-11).
            ->assertSee('OQ-52')
            // Tombol aktif hanya bila bukti ada dan layanan dipilih; status menyebut yang kurang (tiga keadaan + siap).
            ->assertSee('data-proof-require', false)
            ->assertSee('data-need-proof="Unggah bukti bayar untuk mengajukan booking."', false)
            ->assertSee('data-need-field="Pilih jenis layanan untuk mengajukan booking."', false)
            ->assertSee('data-need-both="Pilih jenis layanan dan unggah bukti bayar untuk mengajukan booking."', false)
            ->assertSee('data-ready="Bukti bayar siap diajukan."', false);

        $this->get('/dev/screens/portal/book?date='.$date->toDateString().'&court=1&start='.$start.'&lang=en')
            ->assertOk()
            ->assertSee('Choose a service type and upload the proof of payment to request the booking.');

        $this->get('/dev/screens/portal/book?date='.$date->toDateString().'&court=1&start=05.00&lang=id')
            ->assertOk()
            ->assertSee('Jam ini sudah tidak tersedia')
            ->assertDontSee('data-proof-submit', false);
    }

    public function test_today_dashboard_shows_kpis_live_courts_and_accessible_chart(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev/screens/today')
            ->assertOk()
            ->assertSee('Court sekarang')
            ->assertSee('Menunggu approval')
            ->assertSee('Perlu tindakan')
            ->assertSee('Sesi berjalan per jam')
            ->assertSee('aria-labelledby="t-chart t-chart-desc"', false)
            ->assertSee('Hari tersibuk minggu ini')
            ->assertSee('aria-labelledby="t-week t-week-desc"', false)
            ->assertSee('Court-jam terpakai')
            ->assertSee('Status sesi')
            ->assertSee('Sebagian terisi')
            ->assertSee('Perawatan')
            ->assertSee('Libur')
            ->assertSee('Detail sesi')
            ->getContent();

        // Jadwal court: satu tab + panel per court fisik (Court 1–4); hanya panel pertama tampil tanpa JS.
        $this->assertSame(4, substr_count($html, 'data-live-court'));
        // 4 tab court di Jadwal court + 5 tab (Semua, Court 1–4) di Court-jam.
        $this->assertSame(9, substr_count($html, 'role="tab"'));
        $this->assertSame(2, substr_count($html, 'aria-selected="true"'));
        $this->assertSame(5, substr_count($html, 'data-util-panel'));
        // 5 seri × 7 hari, tiap hari punya tooltip nilai yang bisa difokus.
        $this->assertSame(35, substr_count($html, 'data-trend-point'));
        // Sorotan bawaan: tepat satu hari puncak per seri.
        $this->assertSame(5, preg_match_all('/data-peak\s+tabindex/', $html));
        $this->assertSame(3, preg_match_all('/data-live-court\s+class="[^"]*"\s+hidden/', $html));
        // Kalender bulanan: satu sel per hari per court fisik, tepat satu hari ditandai hari ini per court.
        $this->assertSame(4 * now()->daysInMonth, substr_count($html, 'data-cal-day'));
        $this->assertSame(4, substr_count($html, 'aria-current="date"'));
        // Status live tiap court terlihat di tab tanpa klik (nama + status di aria-label).
        $this->assertSame(4, preg_match_all('/role="tab"[^>]*aria-label="Court [1-4], (Available|Booked|Tutup)"/s', $html));
        // Tiap hari (dan tiap kartu jam, 16) membawa URL detail untuk modal, dan modal ada satu.
        $this->assertSame(4 * now()->daysInMonth + 16, substr_count($html, 'data-detail-url'));
        $this->assertSame(1, substr_count($html, 'id="court-day-dialog"'));
        // Satu kartu rincian per jam operasional 06–21; halaman diatur JS, tiap kartu membuka modal Detail jam.
        $this->assertSame(16, substr_count($html, 'data-pager-item'));
        $this->assertSame(16, substr_count($html, 'data-hour-detail'));
        // Grafik mingguan: tepat satu hari tersibuk diberi label nilai.
        $this->assertSame(1, substr_count($html, 'data-peak-day'));

        $this->get('/dev/screens/today?lang=en')->assertOk()->assertSee('Sessions in progress by hour')->assertSee('Busiest day this week');
    }

    public function test_today_calendar_follows_month_and_court_query_and_ignores_bad_input(): void
    {
        $this->app['env'] = 'local';

        $next = now()->startOfMonth()->addMonth();
        $html = $this->get('/dev/screens/today?month='.$next->format('Y-m').'&court=3')
            ->assertOk()
            ->assertSee($next->locale('id')->translatedFormat('F Y'))
            ->getContent();
        $this->assertSame(1, preg_match('/id="court-tab-3"[^>]*aria-selected="true"/s', $html));
        $this->assertSame(0, preg_match('/id="court-tab-1"[^>]*aria-selected="true"/s', $html));

        // Bulan di luar 12 bulan, format salah, atau array: kembali ke bulan ini tanpa error.
        $current = now()->locale('id')->translatedFormat('F Y');
        foreach (['2099-01', 'abc', '2026-13'] as $bad) {
            $this->get('/dev/screens/today?month='.$bad)->assertOk()->assertSee($current);
        }
        $this->get('/dev/screens/today?month[]=1&court[]=2')->assertOk()->assertSee($current);
    }

    public function test_court_day_detail_shows_sessions_for_that_court_only(): void
    {
        $this->app['env'] = 'local';

        $day = now()->addDays(2);
        $expected = ScheduleFixture::courtDaySessions(CarbonImmutable::parse($day->toDateString()), 2, CarbonImmutable::now());

        $html = $this->get('/dev/screens/today/day?date='.$day->toDateString().'&court=2')
            ->assertOk()
            ->assertSee('data-court-day', false)
            ->assertSee('Court 2')
            ->assertSee('Buka di Jadwal')
            ->getContent();

        $this->assertSame(count($expected), substr_count($html, 'data-session'));
        // Pemilih court di dalam modal: empat court, satu aktif; ringkasan memuat okupansi.
        $this->assertSame(4, substr_count($html, 'data-day-court'));
        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('Tambah sesi', $html);
        $this->get('/dev/screens/today/day?date='.$day->toDateString().'&court=2&lang=en')->assertOk()->assertSee('Open in Schedule');
    }

    public function test_court_day_detail_for_today_shows_live_status_and_closed_days_hide_sessions(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/today/day?date='.now()->toDateString().'&court=1')->assertOk()->assertSee('Sekarang');

        $holiday = now()->setDate(now()->year, 12, 25);
        $this->get('/dev/screens/today/day?date='.$holiday->toDateString().'&court=1')
            ->assertOk()
            ->assertSee('Libur')
            ->assertSee('OQ-39')
            ->assertDontSee('Daftar sesi');
    }

    public function test_today_hour_detail_lists_sessions_of_that_hour_and_rejects_bad_input(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/today/hour?hour=10')
            ->assertOk()
            ->assertSee('data-court-day', false)
            ->assertSee('10.00–11.00')
            ->assertSee('role="progressbar"', false)
            ->assertSee('Buka di Jadwal');
        $this->get('/dev/screens/today/hour?hour=10&lang=en')->assertOk()->assertSee('Open in Schedule');

        foreach (['', '?hour=5', '?hour=22', '?hour=abc', '?hour=1.5', '?hour[]=9'] as $query) {
            $this->get('/dev/screens/today/hour'.$query)->assertNotFound();
        }
    }

    public function test_court_day_detail_rejects_bad_input_and_non_local_env(): void
    {
        $this->app['env'] = 'local';
        $today = now()->toDateString();

        foreach ([
            '?date=abc&court=1',
            '?date=2026-02-30&court=1',
            '?date=2099-01-01&court=1',
            '?date='.$today.'&court=5',
            '?date='.$today.'&court=0',
            '?date='.$today,
            '?date[]=1&court[]=1',
        ] as $query) {
            $this->get('/dev/screens/today/day'.$query)->assertNotFound();
        }

        $this->app['env'] = 'production';
        $this->get('/dev/screens/today/day?date='.$today.'&court=1')->assertNotFound();
    }

    public function test_admin_shell_has_top_navbar_with_more_panel_and_skip_link(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/schedule')
            ->assertOk()
            ->assertSee('href="#main"', false)
            ->assertSee('id="main"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-dialog-open="nav-more"', false)
            ->assertDontSee('<aside', false);
    }

    public function test_approval_tabs_list_decided_requests_without_actions(): void
    {
        $this->app['env'] = 'local';

        // Tab bawaan = Menunggu; nilai tab tidak dikenal (termasuk array) jatuh ke sana, bukan galat 500.
        $this->get('/dev/screens/approvals?tab[]=x')->assertOk()->assertSee('id="reject-dialog"', false);
        $this->get('/dev/screens/approvals?tab=bukan-tab')->assertOk()->assertSee('id="reject-dialog"', false);

        $html = $this->get('/dev/screens/approvals?tab=approved')->assertOk()
            ->assertSee('4 pengajuan disetujui')
            ->assertSee('Lestari Wulandari')
            ->assertSee('Diputuskan')
            ->assertDontSee('id="reject-dialog"', false)
            ->assertDontSee('Lihat contoh: sudah diproses admin lain')
            ->getContent();
        // Tab aktif ditandai aria-current=page, dan ketiga tab muncul beserta hitungannya.
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*Disetujui\s*<span[^>]*>4<\/span>/s', $html);
        $this->assertMatchesRegularExpression('/>\s*Menunggu\s*<span[^>]*>5<\/span>/s', $html);
        $this->assertMatchesRegularExpression('/>\s*Ditolak\s*<span[^>]*>2<\/span>/s', $html);

        // Ditolak: alasan tampil di detail, dan demo "sudah diproses" diabaikan di tab ini.
        $this->get('/dev/screens/approvals?tab=rejected&demo=taken')->assertOk()
            ->assertSee('2 pengajuan ditolak')
            ->assertSee('Nomor referensi pada bukti tidak dapat diverifikasi.')
            ->assertDontSee('sudah diproses admin lain beberapa detik lalu');

        // Id dari tab lain tidak dipilih; item pertama tab dipakai.
        $this->get('/dev/screens/approvals?tab=approved&id=1')->assertOk()->assertSee('DW8K3PQA');

        $this->get('/dev/screens/approvals?tab=rejected&lang=en')->assertOk()
            ->assertSee('2 requests rejected')
            ->assertSee('Rejection reason');
    }

    public function test_approval_queue_blocks_conflicts_and_flags_duplicate_proof(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/approvals')
            ->assertOk()
            ->assertSee('5 menunggu approval')
            ->assertSee('Slot sudah terisi')
            ->assertSee('Bukti sama dipakai booking lain')
            ->assertSee('OQ-35');

        // Item 2 bentrok: tombol Setujui nonaktif dan alasannya tertulis.
        $html = $this->get('/dev/screens/approvals?id=2')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<button type="button"\s+disabled[^>]*>.*?Setujui/s', $html);
        $this->assertStringContainsString('Tidak bisa disetujui karena slot bentrok.', $html);

        $this->get('/dev/screens/approvals?id=1&demo=taken&lang=en')
            ->assertOk()
            ->assertSee('Another admin processed this request');

        $this->get('/dev/screens/approvals?id=99')->assertOk()->assertSee('RQ7M2KXA');
    }

    public function test_booking_list_filters_by_payment_and_search(): void
    {
        $this->app['env'] = 'local';
        $all = BookingFixture::all(CarbonImmutable::now());
        $partial = array_filter($all, fn ($b) => $b['payment'] === PaymentStatus::Partial);

        $this->get('/dev/screens/bookings')->assertOk()->assertSee($all[0]['code']);

        $html = $this->get('/dev/screens/bookings?payment=partial')->assertOk()->getContent();
        foreach ($all as $b) {
            $b['payment'] === PaymentStatus::Partial
                ? $this->assertStringContainsString($b['code'], $html)
                : $this->assertStringNotContainsString('>'.$b['code'].'<', $html);
        }
        $this->assertStringContainsString(count($partial).' booking', $html);

        $this->get('/dev/screens/bookings?q=tidak-ada-yang-cocok&lang=en')
            ->assertOk()
            ->assertSee('No matching bookings')
            ->assertSee('Clear filters');
    }

    public function test_booking_detail_and_invoice_render_without_account_numbers(): void
    {
        $this->app['env'] = 'local';
        $multi = collect(BookingFixture::all(CarbonImmutable::now()))->first(fn ($b) => count($b['courts']) > 1);
        $this->assertNotNull($multi, 'Fixture harus punya booking multi-court (BR-20).');

        $this->get("/dev/screens/bookings/{$multi['code']}")
            ->assertOk()
            ->assertSee('Court 1')
            ->assertSee('Court 2')
            ->assertSee('Batalkan booking')
            ->assertSee('OQ-31');

        $this->get("/dev/screens/bookings/{$multi['code']}/invoice")
            ->assertOk()
            ->assertSee(strtoupper($multi['code']))
            ->assertSee('Angka contoh untuk tata letak')
            ->assertSee('Rekening tujuan resmi diambil dari Pengaturan')
            ->assertSee('data-theme="light" data-theme-locked', false);

        $this->get('/dev/screens/bookings/ZZZZZZZZ')->assertNotFound();
        $this->get('/dev/screens/bookings/bad')->assertNotFound();
    }

    public function test_day_schedule_renders_grid_with_court_tabs_and_session_panels(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/schedule?date=2026-11-20')
            ->assertOk()
            ->assertSee('Jumat, 20 November 2026')
            ->assertSee('gg-day-grid', false)
            ->assertSee('Off-Court')
            ->assertSee('data-dialog-open="session-1"', false)
            ->assertSee('D-050')
            ->assertDontSee('menunggu OQ-30');
    }

    public function test_week_schedule_renders_seven_days_in_english(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get('/dev/screens/schedule?date=2026-11-20&view=week&lang=en')->assertOk();

        $response->assertSee('16 Nov – 22 Nov 2026');
        $this->assertSame(7, substr_count($response->getContent(), 'Open day schedule for'));
    }

    public function test_invalid_query_values_fall_back_to_defaults(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev/screens/schedule?date=2026-02-30&court=99&view=%3Cscript%3E')
            ->assertOk()
            ->assertSee('gg-day-grid', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/data-court="1"\s+data-selected/', $html);
        // Parameter berbahaya hanya boleh muncul ter-encode di URL, tidak pernah sebagai tag.
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertSame(1, substr_count($html, '<script>'), 'Hanya skrip tema bawaan yang boleh ada.');
    }

    public function test_booking_form_prefills_only_valid_values(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/booking/create?date=2026-11-20&court=2&start=08.30')
            ->assertOk()
            ->assertSee('value="2026-11-20"', false)
            ->assertSee('value="510" selected', false)   // 08.30
            ->assertSee('value="570" selected', false);  // selesai default +60 menit

        $this->get('/dev/screens/booking/create?start=23.00&court=x')
            ->assertOk()
            ->assertDontSee('selected', false);
    }

    public function test_booking_conflict_demo_shows_alert_with_override(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/screens/booking/create?demo=conflict')
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Jadwal bentrok')
            ->assertSee('Simpan dengan override');
    }

    public function test_fixture_is_deterministic_and_has_no_overlap_per_court(): void
    {
        $date = CarbonImmutable::parse('2026-11-20');
        $now = CarbonImmutable::parse('2026-11-20 12:00');
        $a = ScheduleFixture::sessionsFor($date, $now);

        $this->assertEquals($a, ScheduleFixture::sessionsFor($date, $now));
        $this->assertNotEmpty($a);

        // Kontrak urutan: court lalu jam, termasuk kembaran multi-court (BR-20).
        $order = array_map(fn ($x) => [$x['court_id'], $x['start_minute']], $a);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);

        foreach (collect($a)->groupBy('court_id') as $sessions) {
            $sorted = $sessions->sortBy('start_minute')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                $this->assertGreaterThanOrEqual($sorted[$i - 1]['end_minute'], $sorted[$i]['start_minute']);
            }
            foreach ($sorted as $s) {
                $this->assertGreaterThanOrEqual(ScheduleFixture::OPEN_MINUTE, $s['start_minute']);
                $this->assertLessThanOrEqual(ScheduleFixture::CLOSE_MINUTE, $s['end_minute']);
            }
        }
    }
}
