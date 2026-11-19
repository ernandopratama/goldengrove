<?php

namespace Tests\Feature;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Support\Demo\BookingFixture;
use App\Support\Demo\PortalFixture;
use App\Support\Demo\ScheduleFixture;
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

        $this->get('/dev/screens/tv?at=23.00&lang=en')->assertOk()->assertSee('Outside opening hours');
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
            ->assertSee('OQ-30')
            ->assertSee('data-dialog-open="cancel-PC8N2QWE"', false)
            ->assertDontSee('data-dialog-open="cancel-PD5R9TYB"', false);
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
            ->assertSee('OQ-29');

        $this->get('/dev/screens/portal/book?date='.$date->toDateString().'&court=1&start=05.00')
            ->assertOk()
            ->assertSee('Jam ini sudah tidak tersedia')
            ->assertDontSee('data-proof-submit', false);
    }

    public function test_today_dashboard_shows_kpis_live_courts_and_accessible_chart(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev/screens/today')
            ->assertOk()
            ->assertSee('Sesi hari ini')
            ->assertSee('Court kosong sekarang')
            ->assertSee('Menunggu approval')
            ->assertSee('Sesi berjalan per jam')
            ->assertSee('aria-labelledby="t-chart t-chart-desc"', false)
            ->assertSee('Lihat sebagai tabel')
            ->getContent();

        // Live court hanya court fisik (Court 1–4), Off-Court tidak punya kartu live.
        $this->assertSame(4, substr_count($html, 'gg-session relative flex min-w-0 flex-col gap-3'));
        // Satu baris tabel alternatif per jam operasional 06–21.
        $this->assertSame(16, substr_count($html, '<td class="tabular">'));

        $this->get('/dev/screens/today?lang=en')->assertOk()->assertSee('Sessions in progress by hour');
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
            ->assertSee('OQ-30');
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
