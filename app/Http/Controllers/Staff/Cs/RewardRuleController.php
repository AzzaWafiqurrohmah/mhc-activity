<?php

// app/Http/Controllers/Staff/Cs/RewardRuleController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Http\Controllers\Controller;
use App\Http\Requests\RewardRuleRequest;
use App\Models\Reward;
use App\Models\RewardRule;
use App\RewardRuleType;
use Illuminate\Http\Request;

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
            'brands'         => Reward::query()->distinct()->orderBy('brand')->pluck('brand'),
            'groups'         => Reward::query()->whereNotNull('choice_group')->distinct()->orderBy('choice_group')->pluck('choice_group'),
            'ruleTypes'      => RewardRuleType::options(),
            'rewardOptions'  => Reward::query()->orderBy('brand')->orderBy('type')->get(['id', 'brand', 'type']),
        ]);
    }

    public function store(RewardRuleRequest $request)
    {
        RewardRule::create($request->ruleData() + [
            'reward_id'  => $request->integer('reward_id'),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Ketentuan ditambahkan.');
    }

    public function update(RewardRuleRequest $request, RewardRule $rule)
    {
        $rule->update($request->ruleData() + ['updated_by' => $request->user()->id]);

        return back()->with('success', 'Ketentuan diperbarui.');
    }

    public function destroy(RewardRule $rule)
    {
        $rule->delete();

        return back()->with('success', 'Ketentuan dihapus.');
    }

    /** Aktif/nonaktif + grup pilihan of one gift. */
    public function settings(Request $request, Reward $reward)
    {
        $data = $request->validate([
            'is_active'    => ['required', 'boolean'],
            'choice_group' => ['nullable', 'string', 'max:100'],
        ], [], ['choice_group' => 'grup pilihan']);

        $reward->update([
            'is_active'    => (bool) $data['is_active'],
            'choice_group' => filled($data['choice_group'] ?? null) ? trim($data['choice_group']) : null,
            'updated_by'   => $request->user()->id,
        ]);

        return back()->with('success', 'Pengaturan hadiah disimpan.');
    }
}