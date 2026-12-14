<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\Coach;
use App\Domain\Players\Models\Player;
use App\Domain\Players\Models\PlayerAlias;
use App\Domain\Players\PlayerName;
use App\Http\Controllers\Controller;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Data pemain (FR-28, FR-29). Route dijaga permission `player.manage`. Identitas = ID unik, bukan nama (BR-61).
 * Pemain tidak dihapus di UI; penggabungan duplikat (FR-33) menyusul.
 */
class PlayerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        // Karakter LIKE di input dianggap biasa; "!" sebagai escape agar sama di MySQL dan SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
        $digits = preg_replace('/\D+/', '', $q);

        // Filter (nilai tak dikenal diabaikan, bukan galat): level dan jenis member dicocokkan persis; coach = id atau "none".
        $f = [
            'level' => $this->filterValue($request->query('level')),
            'member' => $this->filterValue($request->query('member')),
            'coach' => $request->query('coach') === 'none' ? 'none' : (ctype_digit((string) $request->query('coach')) ? (string) $request->query('coach') : ''),
        ];

        $players = Player::query()
            ->when($f['level'] !== '', fn ($query) => $query->where('level', $f['level']))
            ->when($f['member'] !== '', fn ($query) => $query->where('member_type', $f['member']))
            ->when($f['coach'] === 'none', fn ($query) => $query->whereNull('main_coach_id'))
            ->when(! in_array($f['coach'], ['', 'none'], true), fn ($query) => $query->where('main_coach_id', (int) $f['coach']))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($like, $digits) {
                $w->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("nickname like ? escape '!'", [$like]);
                if ($digits !== '') {
                    $w->orWhere('whatsapp', 'like', '%'.ltrim($digits, '0').'%');
                }
            }))
            ->with('mainCoach:id,name')
            ->orderBy('name')->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.players.index', [
            'players' => $players,
            'q' => $q,
            'filters' => $f,
            'coaches' => $this->coaches(),
            'options' => $this->options(),
            // Ringkasan seluruh pemain (bukan hasil filter). Status keaktifan (D-049) menunggu data sesi.
            'summary' => [
                'total' => Player::count(),
                'with_coach' => Player::whereNotNull('main_coach_id')->count(),
                'recent' => Player::where('joined_at', '>=', now()->subDays(30)->toDateString())->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.players.form', ['player' => new Player, 'coaches' => $this->coaches(), 'options' => $this->options(), 'duplicates' => Player::whereIn('id', session('duplicates', []))->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $values = $this->validated($request);
        $this->guardDuplicates($request, $values['name']);

        $player = Player::create($values);
        ActivityLog::record('player.created', $player, ['name' => $player->name]);

        return redirect()->route('admin.players.edit', $player)->with('status', 'created');
    }

    public function edit(Player $player): View
    {
        return view('admin.players.form', ['player' => $player, 'coaches' => $this->coaches(), 'options' => $this->options(), 'duplicates' => Player::whereIn('id', session('duplicates', []))->get()]);
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        $values = $this->validated($request, $player);
        if (PlayerName::key($values['name']) !== PlayerName::key($player->name)) {
            $this->guardDuplicates($request, $values['name'], $player);
        }

        $player->fill($values);
        $changes = [];
        foreach ($player->getDirty() as $field => $new) {
            // Nomor WA dan catatan adalah data pribadi: hanya ditandai berubah (SR-20).
            $changes[$field] = in_array($field, ['whatsapp', 'notes'], true) ? true : ['from' => $player->getOriginal($field), 'to' => $new];
        }
        $player->save();

        if ($changes) {
            ActivityLog::record('player.updated', $player, $changes);
        }

        return redirect()->route('admin.players.edit', $player)->with('status', 'updated');
    }

    private function filterValue(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 30) : '';
    }

    /**
     * Nilai level dan jenis member yang sudah dipakai: dasar pilihan filter dan saran isian form.
     * Daftar resmi menunggu OQ-43, jadi tidak ada nilai bawaan.
     *
     * @return array{levels: list<string>, members: list<string>}
     */
    private function options(): array
    {
        $distinct = fn (string $column) => Player::whereNotNull($column)->where($column, '!=', '')->distinct()->orderBy($column)->pluck($column)->all();

        return ['levels' => $distinct('level'), 'members' => $distinct('member_type')];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Player $player = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:60'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'level' => ['nullable', 'string', 'max:30'],
            'member_type' => ['nullable', 'string', 'max:30'],
            'main_coach_id' => ['nullable', 'integer', 'exists:coaches,id'],
            'joined_at' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $name = PlayerName::normalize($data['name']);
        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('validation.required', ['attribute' => 'name'])]);
        }

        $wa = null;
        if (filled($data['whatsapp'] ?? null)) {
            $wa = PhoneNumber::normalize($data['whatsapp'])
                ?? throw ValidationException::withMessages(['whatsapp' => __('master.invalid_phone')]);
            $taken = Player::withTrashed()->where('whatsapp', $wa)->when($player, fn ($q) => $q->where('id', '!=', $player->id))->exists();
            if ($taken) {
                throw ValidationException::withMessages(['whatsapp' => __('players.whatsapp_taken')]);
            }
        }

        return [
            'name' => $name,
            'nickname' => $this->blank($data['nickname'] ?? null),
            'whatsapp' => $wa,
            'level' => $this->blank($data['level'] ?? null),
            'member_type' => $this->blank($data['member_type'] ?? null),
            'main_coach_id' => $data['main_coach_id'] ?? null,
            'joined_at' => $this->blank($data['joined_at'] ?? null),
            'notes' => $this->blank($data['notes'] ?? null),
        ];
    }

    /** Peringatan nama sama atau alias sama (FR-29): lanjut hanya bila admin mencentang konfirmasi. */
    private function guardDuplicates(Request $request, string $name, ?Player $self = null): void
    {
        if ($request->boolean('confirm_duplicate')) {
            return;
        }

        $key = PlayerName::key($name);
        $exclude = fn ($q) => $self ? $q->where('id', '!=', $self->id) : $q;

        $byName = $exclude(Player::query())->whereRaw('LOWER(name) = ?', [$key])->get();
        $aliasIds = PlayerAlias::whereRaw('LOWER(alias) = ?', [$key])->pluck('player_id');
        $byAlias = $exclude(Player::query())->whereIn('id', $aliasIds)->get();
        /** @var Collection<int, Player> $duplicates */
        $duplicates = $byName->merge($byAlias)->unique('id');

        if ($duplicates->isNotEmpty()) {
            // Daftar ditampilkan di form berikutnya; throw mengembalikan input dan pesan galat.
            session()->flash('duplicates', $duplicates->pluck('id')->all());

            throw ValidationException::withMessages(['name' => __('players.duplicate_name')]);
        }
    }

    private function coaches()
    {
        return Coach::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    private function blank(?string $v): ?string
    {
        return $v === null || trim($v) === '' ? null : trim($v);
    }
}
