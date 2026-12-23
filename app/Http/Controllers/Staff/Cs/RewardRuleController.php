<?php

// app/Http/Controllers/Staff/Cs/RewardRuleController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Http\Controllers\Controller;
use App\Http\Requests\RewardRuleRequest;
use App\Models\Reward;
use App\Models\RewardRule;
use App\Models\User;
use App\RewardRuleType;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RewardRuleController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function index(Request $request)
    {
        $search  = trim((string) $request->query('q'));   // liveTable sends the search box as ?q=
        $brand   = (string) $request->query('brand', '');
        $perPage = (int) $request->query('per_page', self::PER_PAGE[0]);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : self::PER_PAGE[0];

        $rewards = Reward::query()
            ->brandGifts()
            ->with('rules')
            ->when($search !== '', fn ($q) => $q->search($search))
            ->matching($brand)
            ->orderBy('brand')
            ->orderBy('type')
            ->paginate($perPage)
            ->withQueryString();

        return view('staff.cs.reward.rules.index', [
            'rewards'        => $rewards,
            'search'         => $search,
            'filters'        => ['brand' => $brand],
            'perPage'        => $perPage,
            'perPageOptions' => self::PER_PAGE,
            'brands'         => Reward::query()->brandGifts()->distinct()->orderBy('brand')->pluck('brand'),
            'groups'         => Reward::query()->brandGifts()->whereNotNull('choice_group')->distinct()->orderBy('choice_group')->pluck('choice_group'),
            'ruleTypes'      => RewardRuleType::options(),
            'rewardOptions'  => Reward::query()->brandGifts()->orderBy('brand')->orderBy('type')->get(['id', 'brand', 'type']),
        ]);
    }

    public function store(RewardRuleRequest $request)
    {
        $data = $this->withStockOutTrail($request->ruleData(), $request->user());

        RewardRule::create($data + [
            'reward_id'  => $request->integer('reward_id'),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Ketentuan ditambahkan.');
    }

    public function update(RewardRuleRequest $request, RewardRule $rule)
    {
        // Ketentuan yang periodenya sudah lewat tidak diedit lagi: cukup dilanjutkan atau dihapus.
        abort_if($rule->isPastPeriod(), 422, 'Ketentuan yang sudah berakhir tidak bisa diedit. Gunakan Lanjutkan atau Hapus.');

        $data = $this->withStockOutTrail($request->ruleData(), $request->user(), $rule);

        $rule->update($data + ['updated_by' => $request->user()->id]);

        return back()->with('success', 'Ketentuan diperbarui.');
    }

    /** Ketentuan yang periodenya sudah lewat: lanjut sampai stok habis, atau berhenti. */
    public function continuation(Request $request, RewardRule $rule)
    {
        abort_unless($rule->isPastPeriod(), 422, 'Periode ketentuan ini belum berakhir.');

        $data = $request->validate([
            'until_stock_out' => ['required', 'boolean'],
        ], [], ['until_stock_out' => 'pilihan lanjutan']);

        $continue = (bool) $data['until_stock_out'];
        $rule->loadMissing('reward');

        if ($continue && $rule->reward->stock <= 0) {
            throw ValidationException::withMessages([
                'until_stock_out' => 'Stok hadiah sudah habis, ketentuan tidak bisa dilanjutkan.',
            ]);
        }

        $trail = $this->withStockOutTrail(['until_stock_out' => $continue], $request->user(), $rule);

        $rule->update($trail + ['updated_by' => $request->user()->id]);

        return back()->with('success', $continue
            ? 'Ketentuan dilanjutkan sampai stok habis.'
            : 'Ketentuan dihentikan.');
    }

    public function destroy(RewardRule $rule)
    {
        $rule->delete();

        return back()->with('success', 'Ketentuan dihapus.');
    }

    /** Grup pilihan of one gift. */
    public function settings(Request $request, Reward $reward)
    {
        $data = $request->validate([
            'choice_group' => ['nullable', 'string', 'max:100'],
        ], [], ['choice_group' => 'grup pilihan']);

        $reward->update([
            'choice_group' => filled($data['choice_group'] ?? null) ? trim($data['choice_group']) : null,
            'updated_by'   => $request->user()->id,
        ]);

        return back()->with('success', 'Pengaturan hadiah disimpan.');
    }

    /**
     * Jejak "lanjut sampai stok habis": siapa dan kapan mencentang.
     * Kalau sudah tercentang sebelumnya, jejak lama dipertahankan.
     * Kalau dicentang dilepas, jejaknya dihapus.
     */
    private function withStockOutTrail(array $data, User $user, ?RewardRule $rule = null): array
    {
        if (! $data['until_stock_out']) {
            return $data + ['until_stock_out_by_name' => null, 'until_stock_out_at' => null];
        }

        if ($rule?->until_stock_out) {
            return $data;
        }

        return $data + ['until_stock_out_by_name' => $user->name, 'until_stock_out_at' => now()];
    }
}