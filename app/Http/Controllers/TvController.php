<?php

namespace App\Http\Controllers;

use App\Domain\Booking\SessionStatus;
use App\Domain\Display\Enums\CourtLiveStatus;
use App\Domain\Display\TvName;
use App\Models\BookingSession;
use App\Models\Court;
use Illuminate\Http\Response;

/** Layar TV lobi (FR-60): hanya baca, nama depan + inisial (D-029), tanpa nomor WA dan uang (SR-06a). */
class TvController extends Controller
{
    public function __invoke(string $token): Response
    {
        $secret = (string) config('tv.token');
        abort_unless(strlen($secret) >= 32 && hash_equals($secret, $token), 404);

        $now = now();
        $time = $now->format('H:i');
        $open = $time >= '06:00' && $time < '22:00';
        $courts = Court::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color'])->keyBy('id')->toArray();

        $sessions = BookingSession::with('booking.customer')
            ->whereDate('session_date', $now)
            ->whereIn('status', SessionStatus::occupying())
            ->orderBy('start_time')->orderBy('court_id')
            ->get()
            ->map(fn (BookingSession $s) => [
                'court_id' => $s->court_id,
                'start' => substr($s->start_time, 0, 5),
                'end' => substr($s->end_time, 0, 5),
                'name' => TvName::format($s->booking->customer->full_name).($s->participant_count > 1 ? ' +'.($s->participant_count - 1) : ''),
            ]);

        $live = [];
        foreach ($courts as $id => $court) {
            $mine = $sessions->where('court_id', $id);
            $current = $mine->first(fn ($s) => $s['start'] <= $time && $s['end'] > $time);
            $next = $mine->first(fn ($s) => $s['start'] > $time);
            $live[] = [
                'court' => $court,
                'status' => ! $open ? CourtLiveStatus::Closed : ($current ? CourtLiveStatus::Booked : CourtLiveStatus::Available),
                'now' => $current ? ['time' => $current['start'].'–'.$current['end'], 'name' => $current['name']] : null,
                'next' => $next ? ['time' => $next['start'], 'name' => $next['name']] : null,
            ];
        }

        $upcoming = $sessions->filter(fn ($s) => $s['start'] > $time)->take(10)
            ->map(fn ($s) => ['time' => $s['start'], 'name' => $s['name'], 'court' => $courts[$s['court_id']] ?? ['name' => 'Off-Court', 'color' => null]])
            ->values()->all();

        return response()
            ->view('tv', ['now' => $now, 'frozen' => false, 'live' => $live, 'pages' => array_chunk($upcoming, 5)])
            ->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex']);
    }
}
