<?php

namespace App\Http\Controllers;

use App\Models\SavedCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SavedCredentialController extends Controller
{
    public function index(Request $request): View
    {
        $credentials = $request->user()->savedCredentials()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'login_id', 'riot_id', 'sort_order', 'created_at', 'updated_at']);

        return view('saved-ids.index', ['credentials' => $credentials]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login_id' => ['required', 'string', 'max:255'],
            'riot_id' => ['nullable', 'string', 'max:41'],
            'password' => ['required', 'string', 'max:4096'],
        ]);
        $data['riot_id'] = $this->normalizeRiotId($data['riot_id'] ?? null);

        $attributes = [
            'login_id' => $data['login_id'],
            'riot_id' => $data['riot_id'],
            'password' => $data['password'],
            'sort_order' => 0,
        ];
        $credentials = $request->user()->savedCredentials();

        DB::transaction(function () use ($credentials, $attributes): void {
            $credentials->increment('sort_order');
            $credentials->create($attributes);
        });

        return back();
    }

    public function edit(Request $request, SavedCredential $savedCredential): View
    {
        abort_unless($savedCredential->user_id === $request->user()->id, 404);

        return view('saved-ids.edit', ['credential' => $savedCredential]);
    }

    public function update(Request $request, SavedCredential $savedCredential): RedirectResponse
    {
        abort_unless($savedCredential->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'login_id' => ['required', 'string', 'max:255'],
            'riot_id' => ['nullable', 'string', 'max:41'],
            'password' => ['nullable', 'string', 'max:4096'],
        ]);
        $attributes = [
            'login_id' => $data['login_id'],
            'riot_id' => array_key_exists('riot_id', $data)
                ? $this->normalizeRiotId($data['riot_id'])
                : $savedCredential->riot_id,
        ];
        if (($data['password'] ?? null) !== null) {
            $attributes['password'] = $data['password'];
        }

        $savedCredential->update($attributes);

        return redirect()->route('saved-ids.index');
    }

    public function reveal(Request $request, SavedCredential $savedCredential): JsonResponse
    {
        abort_unless($savedCredential->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'confirmation_password' => ['required', 'string'],
        ]);

        if (! Hash::check($data['confirmation_password'], $request->user()->getAuthPassword())) {
            return response()->json(['message' => 'Incorrect website password.'], 422)
                ->header('Cache-Control', 'no-store, private');
        }

        return response()->json(['password' => $savedCredential->password])
            ->header('Cache-Control', 'no-store, private');
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'distinct'],
        ]);
        $user = $request->user();
        $orderedIds = array_map('intval', $data['order']);
        $sortedOrderedIds = $orderedIds;
        sort($sortedOrderedIds);

        $saved = DB::transaction(function () use ($user, $orderedIds, $sortedOrderedIds): bool {
            $credentialIds = $user->savedCredentials()
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            if ($credentialIds !== $sortedOrderedIds) {
                return false;
            }

            foreach ($orderedIds as $position => $credentialId) {
                $user->savedCredentials()
                    ->whereKey($credentialId)
                    ->update(['sort_order' => $position]);
            }

            return true;
        });

        if (! $saved) {
            return response()->json([
                'message' => 'Order must include each of your saved IDs exactly once.',
            ], 422);
        }

        return response()->json(['status' => 'ok']);
    }

    public function destroy(Request $request, SavedCredential $savedCredential): RedirectResponse
    {
        abort_unless($savedCredential->user_id === $request->user()->id, 404);
        $savedCredential->delete();

        return back();
    }

    private function normalizeRiotId(?string $riotId): ?string
    {
        $riotId = trim((string) $riotId);
        if ($riotId === '') {
            return null;
        }

        $parts = explode('#', $riotId);
        $name = trim($parts[0] ?? '');
        $tag = trim($parts[1] ?? '');

        if (count($parts) !== 2 || $name === '' || $tag === ''
            || Str::length($name) > 32 || Str::length($tag) > 8) {
            throw ValidationException::withMessages([
                'riot_id' => 'Enter a valid Riot ID as name#tag, or leave it blank.',
            ]);
        }

        return $name.'#'.$tag;
    }
}
