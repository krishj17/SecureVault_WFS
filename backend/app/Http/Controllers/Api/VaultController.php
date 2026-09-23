<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VaultController extends Controller
{
    public function index(Request $request)
    {
        $vaults = Vault::with(['recipients', 'items'])->where('owner_id', $request->user()->id)->latest()->get();
        return response()->json(['message' => 'All user vaults', 'vaults' => $vaults->map(fn ($vault) => $this->view($vault, false))]);
    }

    public function store(Request $request)
    {
        $data = $this->validateVault($request);
        $vault = DB::transaction(fn () => $this->saveVault(new Vault(), $data, $request->user()->id));
        return response()->json(['message' => 'Vault created successfully.', 'vault' => $this->view($vault)], 201);
    }

    public function show(Request $request, string $id)
    {
        $vault = $this->owned($request, $id);
        return response()->json(['message' => 'Found vault', 'vault' => $this->view($vault)]);
    }

    public function update(Request $request, string $id)
    {
        $vault = $this->owned($request, $id);
        $data = $this->validateVault($request);
        $vault = DB::transaction(fn () => $this->saveVault($vault, $data, $request->user()->id));
        return response()->json(['message' => 'Vault updated successfully.', 'vault' => $this->view($vault)]);
    }

    public function destroy(Request $request, string $id)
    {
        $this->owned($request, $id)->delete();
        return response()->json(['message' => 'Vault and all its items deleted successfully.']);
    }

    public function checkin(Request $request, string $id)
    {
        $vault = $this->owned($request, $id);
        if ($vault->status === 'released') return response()->json(['message' => 'Released vault cannot be checked in.'], 400);
        $now = now();
        $vault->update(['status' => 'active', 'last_active_at' => $now, 'next_check_at' => $now->copy()->addSeconds($this->minutesToSeconds($vault->check_in_interval)), 'grace_period_ends_at' => null]);
        return response()->json(['message' => 'Check-in successful! Vault timer has been reset.', 'vault' => $this->view($vault->fresh(['recipients', 'items']))]);
    }

    public function access(Request $request, string $id)
    {
        $token = (string) $request->query('token', '');
        if ($token === '') return response()->json(['message' => 'Access token is required.'], 401);
        $vault = Vault::with(['recipients', 'items'])->find($id);
        if (!$vault) return response()->json(['message' => 'Vault not found.'], 404);
        if ($vault->status !== 'released') return response()->json(['message' => 'Vault has not been released.'], 403);
        if (!$vault->token_hash || !password_verify($token, $vault->token_hash)) return response()->json(['message' => 'Invalid access token.'], 401);
        $view = $this->view($vault);
        return response()->json(['message' => 'Vault access granted.', 'vault' => ['id' => $view['_id'], '_id' => $view['_id'], 'name' => $view['name'], 'recipients' => $view['recipients'], 'items' => $view['items'], 'releasedAt' => $view['releasedAt']]]);
    }

    private function validateVault(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['required', 'email', 'max:254'],
            'checkInInterval' => ['required', 'numeric', 'decimal:0,2', 'min:0.1'],
            'gracePeriod' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ]);
        if ((float) $data['gracePeriod'] > 0 && (float) $data['gracePeriod'] < 0.1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['gracePeriod' => 'The grace period must be 0 or at least 0.1 minutes.']);
        }
        $data['recipients'] = array_values(array_unique(array_map(fn ($email) => Str::lower(trim($email)), $data['recipients'])));
        return $data;
    }

    private function saveVault(Vault $vault, array $data, string $userId): Vault
    {
        $now = now();
        $attributes = ['owner_id' => $userId, 'name' => trim($data['name']), 'check_in_interval' => $data['checkInInterval'], 'grace_period' => $data['gracePeriod'], 'next_check_at' => $now->copy()->addSeconds($this->minutesToSeconds($data['checkInInterval']))];
        if (!$vault->exists) {
            $attributes['last_active_at'] = $now;
            $vault->status = 'active';
        }
        $vault->fill($attributes);
        $vault->save();
        $vault->recipients()->delete();
        foreach ($data['recipients'] as $email) $vault->recipients()->create(['email' => $email, 'created_at' => $now]);
        return $vault->fresh(['recipients', 'items']);
    }

    private function owned(Request $request, string $id): Vault
    {
        return Vault::with(['recipients', 'items'])->where('owner_id', $request->user()->id)->findOrFail($id);
    }

    private function view(Vault $vault, bool $includeItems = true): array
    {
        return ['_id' => $vault->id, 'name' => $vault->name, 'recipients' => $vault->recipients->pluck('email')->values(), 'checkInInterval' => (float) $vault->check_in_interval, 'gracePeriod' => (float) $vault->grace_period, 'status' => $vault->status, 'lastActiveAt' => $vault->last_active_at, 'nextCheckAt' => $vault->next_check_at, 'gracePeriodEndsAt' => $vault->grace_period_ends_at, 'releasedAt' => $vault->released_at, 'createdAt' => $vault->created_at, 'updatedAt' => $vault->updated_at, 'items' => $includeItems ? $vault->items->map(fn ($item) => ['_id' => $item->id, 'title' => $item->title, 'content' => $item->content, 'createdAt' => $item->created_at, 'updatedAt' => $item->updated_at])->values() : []];
    }

    private function minutesToSeconds(float|string $minutes): int
    {
        return (int) round((float) $minutes * 60);
    }
}
