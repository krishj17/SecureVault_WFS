<?php

namespace App\Console\Commands;

use App\Models\Vault;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ProcessVaults extends Command
{
    protected $signature = 'vaults:process';
    protected $description = 'Move overdue vaults through their grace and release stages';

    public function handle(): int
    {
        $entered = 0;
        $released = 0;
        Vault::where('status', 'active')->where('next_check_at', '<=', now())->orderBy('id')->chunkById(100, function ($vaults) use (&$entered) {
            foreach ($vaults as $candidate) {
                $ownerEmail = null;
                $vault = DB::transaction(function () use ($candidate, &$ownerEmail) {
                    $vault = Vault::whereKey($candidate->id)->lockForUpdate()->first();
                    if (!$vault || $vault->status !== 'active' || $vault->next_check_at->isFuture()) return null;
                    $vault->status = 'in_grace_period';
                    $vault->grace_period_ends_at = $vault->next_check_at->copy()->addSeconds((int) round((float) $vault->grace_period * 60));
                    $vault->save();
                    $ownerEmail = $vault->owner()->value('email');
                    return $vault;
                });
                if (!$vault) continue;
                $entered++;
                if ($ownerEmail) $this->send($ownerEmail, 'Digital Vault check-in needed', "Your vault '{$vault->name}' entered its grace period. Check in before {$vault->grace_period_ends_at} to prevent release.");
            }
        });

        Vault::where('status', 'in_grace_period')->where('grace_period_ends_at', '<=', now())->orderBy('id')->chunkById(100, function ($vaults) use (&$released) {
            foreach ($vaults as $candidate) {
                $recipients = [];
                $token = bin2hex(random_bytes(32));
                $vault = DB::transaction(function () use ($candidate, $token, &$recipients) {
                    $vault = Vault::with('recipients')->whereKey($candidate->id)->lockForUpdate()->first();
                    if (!$vault || $vault->status !== 'in_grace_period' || $vault->grace_period_ends_at->isFuture()) return null;
                    $vault->status = 'released';
                    $vault->token_hash = password_hash($token, PASSWORD_DEFAULT);
                    $vault->released_at = now();
                    $vault->save();
                    $recipients = $vault->recipients->pluck('email')->all();
                    return $vault;
                });
                if (!$vault) continue;
                $released++;
                $url = rtrim((string) config('app.frontend_url'), '/') . '/vault/access/' . $vault->id . '?token=' . rawurlencode($token);
                foreach ($recipients as $email) $this->send($email, 'A Digital Vault has been released to you', "The vault '{$vault->name}' is now available: {$url}");
            }
        });
        $this->info("Entered grace: {$entered}; released: {$released}.");
        return self::SUCCESS;
    }

    private function send(string $email, string $subject, string $message): void
    {
        try { Mail::raw($message, fn ($mail) => $mail->to($email)->subject($subject)); }
        catch (\Throwable $error) { report($error); $this->error("Could not email {$email}: {$error->getMessage()}"); }
    }
}
