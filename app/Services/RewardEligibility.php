<?php

// app/Services/RewardEligibility.php
namespace App\Services;

use App\Models\Reward;
use Illuminate\Support\Collection;

/**
 * Cek Hadiah: which gifts of a brand fit a purchase amount.
 * Read-only. It never saves anything or touches stock.
 */
class RewardEligibility
{
    /**
     * @return array{
     *   singles: Collection,  eligible, given on their own
     *   choices: Collection,  eligible, grouped by choice_group (customer picks one)
     *   check:   Collection,  only manual rules (specific product / sales), CS decides
     *   none:    Collection,  no rules yet
     *   short:   Collection,  not eligible yet
     * }
     */
    public function check(string $brand, int $amount): array
    {
        $rewards = Reward::query()
            ->where('brand', $brand)
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with('rules')
            ->orderBy('type')
            ->get();

        $buckets = ['eligible' => collect(), 'check' => collect(), 'none' => collect(), 'short' => collect()];

        foreach ($rewards as $reward) {
            [$status, $info] = $this->evaluate($reward, $amount);
            $buckets[$status]->push(['reward' => $reward] + $info);
        }

        return $this->splitChoices($buckets['eligible']) + [
            'check' => $buckets['check'],
            'none'  => $buckets['none'],
            'short' => $buckets['short'],
        ];
    }

    /** @return array{0: string, 1: array} status and extra info for the view */
    private function evaluate(Reward $reward, int $amount): array
    {
        if ($reward->rules->isEmpty()) {
            return ['none', []];
        }

        // Rules of one gift are alternatives (OR): the best automatic result wins.
        $qty = $reward->rules
            ->map(fn ($rule) => $rule->qtyFor($amount))
            ->reject(fn ($q) => $q === null)
            ->max() ?? 0;

        if ($qty > 0) {
            return ['eligible', ['qty' => $qty]];
        }

        // How much more the customer would need for the nearest minimum.
        $shortBy = $reward->rules
            ->filter(fn ($rule) => $rule->type->isAutomatic())
            ->map(fn ($rule) => $rule->min_amount - $amount)
            ->min();

        $manual = $reward->rules->reject(fn ($rule) => $rule->type->isAutomatic());

        if ($manual->isNotEmpty()) {
            return ['check', ['rules' => $manual, 'short_by' => $shortBy]];
        }

        return ['short', ['short_by' => $shortBy]];
    }

    /** Same choice_group with 2+ eligible gifts = pick one. A lone one is just a normal gift. */
    private function splitChoices(Collection $eligible): array
    {
        $groups = $eligible->groupBy(fn ($item) => $item['reward']->choice_group ?? '');

        $singles = $groups->pull('', collect());
        $choices = $groups->filter(fn ($items) => $items->count() > 1);
        $singles = $singles->concat($groups->filter(fn ($items) => $items->count() === 1)->flatten(1));

        return ['singles' => $singles, 'choices' => $choices];
    }
}