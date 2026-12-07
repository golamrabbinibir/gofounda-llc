<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class ReferralService
{
    public function codeFor(User $user): string
    {
        if (! $user->referral_code) {
            do {
                $code = strtoupper(Str::random(7));
            } while (User::where('referral_code', $code)->exists());
            $user->forceFill(['referral_code' => $code])->save();
        }

        return $user->referral_code;
    }

    /** Remember who invited this person (called on registration). */
    public function attach(User $new, ?string $code): void
    {
        if (! $code) {
            return;
        }
        $ref = User::where('referral_code', strtoupper(trim($code)))->where('id', '!=', $new->id)->first();
        if ($ref) {
            $new->forceFill(['referred_by' => $ref->id])->save();
        }
    }

    /** First paid order of an invited client: credit the inviter once. */
    public function rewardFirstOrder(User $buyer): void
    {
        if (! $buyer->referred_by || $buyer->referral_rewarded) {
            return;
        }
        $ref = User::find($buyer->referred_by);
        $bonus = (float) config('llc.referral_bonus', 0);
        $welcome = (float) config('llc.referral_welcome', 0);
        $buyer->forceFill(['referral_rewarded' => true])->save();
        if (! $ref) {
            return;
        }
        $wallet = app(WalletService::class);
        $notes = app(NotificationService::class);
        if ($bonus > 0) {
            $wallet->credit($ref, $bonus, 'referral', 'user', $buyer->id, 'referral-'.$buyer->id, 'Referral bonus: '.$buyer->name.' placed a first order');
            $notes->notify($ref, 'referral', 'Referral bonus received', 'You earned '.money($bonus).' because '.$buyer->name.' placed a first order.', '/referrals');
        }
        if ($welcome > 0) {
            $wallet->credit($buyer, $welcome, 'referral', 'user', $buyer->id, 'referral-welcome-'.$buyer->id, 'Welcome bonus for joining by invitation');
        }
    }
}
