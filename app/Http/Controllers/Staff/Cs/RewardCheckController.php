<?php

// app/Http/Controllers/Staff/Cs/RewardCheckController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Http\Controllers\Controller;
use App\Services\RewardEligibility;
use Illuminate\Http\Request;

/** Cek Hadiah: returns an HTML fragment for the modal. Saves nothing. */
class RewardCheckController extends Controller
{
    public function __invoke(Request $request, RewardEligibility $eligibility)
    {
        $data = $request->validate([
            'brand'  => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:0'],
        ]);

        return view('staff.cs.reward.rules._check-result', [
            'brand'  => $data['brand'],
            'amount' => (int) $data['amount'],
            'result' => $eligibility->check($data['brand'], (int) $data['amount']),
        ]);
    }
}