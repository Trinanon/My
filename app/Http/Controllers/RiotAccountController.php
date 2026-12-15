<?php

namespace App\Http\Controllers;

use App\Models\RiotAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RiotAccountController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = $request->user()->riotAccounts()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('riot.index', ['accounts' => $accounts]);
    }

    public function store(Request $request): RedirectResponse
    {
        $parts = explode('#', trim((string) $request->input('riot_id')));
        if (count($parts) !== 2) {
            throw ValidationException::withMessages([
                'riot_id' => 'Enter the full Riot ID as name#tag.',
            ]);
        }

        $request->merge([
            'game_name' => trim($parts[0]),
            'tagline' => trim($parts[1]),
        ]);
        $data = $request->validate([
            'game_name' => ['required', 'string', 'max:32'],
            'tagline' => ['required', 'string', 'max:8'],
            'region' => ['required', 'in:AP,NA,EU,KR'],
        ]);

        if ($request->user()->riotAccounts()
            ->where('game_name', $data['game_name'])
            ->where('tagline', $data['tagline'])
            ->exists()) {
            return back()->withErrors(['game_name' => 'This Riot ID is already saved.'])->withInput();
        }

        $accounts = $request->user()->riotAccounts();
        DB::transaction(function () use ($accounts, $data): void {
            $accounts->increment('sort_order');
            $accounts->create($data + ['sort_order' => 0]);
        });

        return back();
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
            $accountIds = $user->riotAccounts()
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();

            if ($accountIds !== $sortedOrderedIds) {
                return false;
            }

            foreach ($orderedIds as $position => $accountId) {
                $user->riotAccounts()
                    ->whereKey($accountId)
                    ->update(['sort_order' => $position]);
            }

            return true;
        });

        if (! $saved) {
            return response()->json([
                'message' => 'Order must include each of your saved Riot IDs exactly once.',
            ], 422);
        }

        return response()->json(['status' => 'ok']);
    }

    public function refreshRank(Request $request, RiotAccount $riotAccount): RedirectResponse
    {
        abort_unless($riotAccount->user_id === $request->user()->id, 404);

        $apiKey = trim((string) config('services.ugilabs.key'));
        if ($apiKey === '') {
            return back()->with('rank_error', 'UGILABS_API_KEY is not configured');
        }

        $result = $this->fetchCurrentRating($riotAccount, $apiKey);
        if ($result['error'] !== null || $result['value'] === null) {
            return back()->with('rank_error', $result['error'] ?? 'Current rating could not be refreshed');
        }

        $riotAccount->update(['rank' => $result['value']]);

        return back();
    }

    public function destroy(Request $request, RiotAccount $riotAccount): RedirectResponse
    {
        abort_unless($riotAccount->user_id === $request->user()->id, 404);
        $riotAccount->delete();

        return back()->with('status', 'Riot ID removed.')->with('status_theme', 'dark');
    }

    /**
     * @return array{value: ?string, error: ?string}
     */
    private function fetchCurrentRating(RiotAccount $account, string $apiKey): array
    {
        $url = sprintf(
            'https://api.ugilabs.com/v1/rank/%s/%s/%s',
            strtolower($account->region),
            rawurlencode($account->game_name),
            rawurlencode($account->tagline),
        );

        try {
            $response = Http::acceptJson()
                ->withToken($apiKey)
                ->timeout(8)
                ->get($url);
        } catch (ConnectionException) {
            return ['value' => null, 'error' => 'Rank API connection failed'];
        }

        if (! $response->successful()) {
            $code = $response->json('code');

            return [
                'value' => null,
                'error' => is_string($code)
                    ? 'Rank API error: '.$code
                    : 'Rank API error (HTTP '.$response->status().')',
            ];
        }

        $rating = $response->json('data.current_data.currenttierpatched');
        if (! is_string($rating) || trim($rating) === '') {
            return ['value' => null, 'error' => 'Rank API response did not include a current rating'];
        }

        $rating = trim($rating);

        return ['value' => $rating, 'error' => null];
    }
}
