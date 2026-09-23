<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VaultItemController extends Controller
{
    public function store(Request $request, string $id)
    {
        $vault = $this->ownedVault($request, $id);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'content' => ['required', 'string']]);
        $item = $vault->items()->create(['id' => (string) Str::uuid(), ...$data]);
        return response()->json(['message' => 'Item added.', 'item' => $this->view($item)], 201);
    }

    public function update(Request $request, string $id, string $itemId)
    {
        $vault = $this->ownedVault($request, $id);
        $item = $vault->items()->findOrFail($itemId);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'content' => ['required', 'string']]);
        $item->update($data);
        return response()->json(['message' => 'Item updated successfully.', 'item' => $this->view($item->fresh())]);
    }

    public function destroy(Request $request, string $id, string $itemId)
    {
        $this->ownedVault($request, $id)->items()->findOrFail($itemId)->delete();
        return response()->json(['message' => 'Item deleted successfully.']);
    }

    private function ownedVault(Request $request, string $id): Vault
    {
        return Vault::where('owner_id', $request->user()->id)->findOrFail($id);
    }

    private function view($item): array
    {
        return ['_id' => $item->id, 'title' => $item->title, 'content' => $item->content, 'createdAt' => $item->created_at, 'updatedAt' => $item->updated_at];
    }
}
