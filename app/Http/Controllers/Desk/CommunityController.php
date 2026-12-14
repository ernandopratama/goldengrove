<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\SessionStatus;
use App\Domain\Players\Enums\PlayerActivityStatus;
use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/** Dashboard komunitas: siapa yang main, kapan terakhir, dan siapa yang perlu dihubungi. Memuat nomor WA: akses penuh. */
class CommunityController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $players = [];
        $slots = $unidentified = 0;

        // shortcut: seluruh riwayat dibaca ke memori; agregasi di SQL bila sesi sudah puluhan ribu.
        $sessions = BookingSession::query()
            ->whereIn('status', SessionStatus::occupying())
            ->whereDate('session_date', '<=', today())
            ->with('booking.customer', 'booking.classType', 'participants')
            ->orderBy('session_date')
            ->lazy(500);

        foreach ($sessions as $session) {
            // Sewa court tidak punya daftar peserta: pemesannya yang dihitung.
            $people = $session->participants->push($session->booking->customer)->unique('id');
            $coached = (bool) $session->booking->classType->uses_coach;
            $slots += max($session->participant_count, $people->count());
            $unidentified += max(0, $session->participant_count - $people->count());

            foreach ($people as $customer) {
                $players[$customer->id] ??= [
                    'id' => $customer->id, 'name' => $customer->full_name, 'phone' => $customer->phone,
                    'first' => $session->session_date, 'total' => 0, 'coach' => 0, 'court' => 0,
                ];
                $players[$customer->id]['last'] = $session->session_date;
                $players[$customer->id]['total']++;
                $players[$customer->id][$coached ? 'coach' : 'court']++;
            }
        }

        $counts = array_fill_keys(array_column(PlayerActivityStatus::cases(), 'value'), 0);
        $newFrom = today()->subDays(config('community.new_days'))->toDateString();
        $new = 0;

        foreach ($players as &$player) {
            $player['days'] = (int) Carbon::parse($player['last'])->diffInDays(today());
            $player['status'] = $this->status($player['days'])->value;
            $counts[$player['status']]++;
            $new += $player['first'] >= $newFrom ? 1 : 0;
        }
        unset($player);

        usort($players, fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']));

        return response()->json([
            'summary' => $counts + [
                'total' => count($players),
                'new' => $new,
                'new_days' => config('community.new_days'),
                'activities' => $slots,
                'identified_pct' => $slots > 0 ? round(($slots - $unidentified) / $slots * 100, 1) : null,
                'thresholds' => [config('community.active_days'), config('community.returning_days'), config('community.inactive_days')],
            ],
            'players' => $players,
        ]);
    }

    private function status(int $days): PlayerActivityStatus
    {
        return match (true) {
            $days <= config('community.active_days') => PlayerActivityStatus::Active,
            $days <= config('community.returning_days') => PlayerActivityStatus::Returning,
            $days <= config('community.inactive_days') => PlayerActivityStatus::Inactive,
            default => PlayerActivityStatus::Dormant,
        };
    }
}
