<?php

namespace App\Services\External;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Thin client for the OpenAlex API (openalex.org).
 *
 * OpenAlex is free, requires no key, and returns scholarly works with
 * concepts, keywords, and citation counts. We use it to enrich a proposal
 * with the top related papers — a signal the chair can see alongside the
 * internal archive match.
 *
 * All failures are swallowed and logged; the feature degrades to "no
 * external data" rather than breaking the submit flow.
 */
final class OpenAlexClient
{
    private const BASE = 'https://api.openalex.org';

    public function __construct(
        private readonly int $timeout = 4,
        private readonly int $maxResults = 5,
    ) {}

    /**
     * Search for works whose title/abstract overlap the given query.
     *
     * @return array<int, array{id: string, title: string, year: int|null, cited_by_count: int, concepts: array<string>}>
     */
    public function searchByTitle(string $title): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->get(self::BASE.'/works', [
                    'filter' => 'title.search:'.Str::limit($title, 120),
                    'per-page' => $this->maxResults,
                    'select' => 'id,display_name,publication_year,cited_by_count,concepts',
                ]);

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json();

            return collect($data['results'] ?? [])
                ->map(fn (array $work) => [
                    'id' => $work['id'],
                    'title' => $work['display_name'],
                    'year' => $work['publication_year'],
                    'cited_by_count' => $work['cited_by_count'] ?? 0,
                    'concepts' => collect($work['concepts'] ?? [])
                        ->sortByDesc('score')
                        ->take(5)
                        ->pluck('display_name')
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        } catch (\Throwable $exception) {
            // Network, timeout, DNS, invalid JSON — all become "no data".
            logger()->debug('OpenAlex lookup failed', ['error' => $exception->getMessage()]);

            return [];
        }
    }
}
