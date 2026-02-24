<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SearchApiController extends Controller
{
    public function index(Request $request)
    {
        return view('search');
    }

    public function search(Request $request)
    {
        $queries = array_filter($request->queries ?? []);

        if (empty($queries)) {
            return redirect()->back()->withInput()->with('error', 'Please enter at least one search query');
        }

        $results = [];

        foreach ($queries as $query) {

            try {
                $response = Http::timeout(30)->get(
                    env('VALUESERP_BASE_URL') . '/live/search',
                    [
                        'api_key' => env('VALUESERP_API_KEY'),
                        'q'       => $query,
                        'engine'  => 'google',
                    ]
                );

                if ($response->failed()) {
                    return redirect()->back()->withInput()->with('error', "API failed for query: {$query}");
                }

                $data = $response->json();

                if (empty($data['organic_results'])) {
                    continue;
                }

                foreach ($data['organic_results'] as $item) {
                    $results[] = [
                        'query'   => $query,
                        'title'   => $item['title'] ?? '',
                        'link'    => $item['link'] ?? '',
                        'snippet' => $item['snippet'] ?? '',
                    ];
                }

            } catch (\Exception $e) {
                return redirect()->back()->withInput()->with('error', 'API timeout or network issue. Please try again later.');
            }
        }

        if (empty($results)) {
            return redirect()->back()->withInput()->with('error', 'No results found for given queries.');
        }

        Session::put('search_results', $results);

        return view('search', compact('results'));
    }

    public function exportCsv()
    {
        $results = Session::get('search_results');

        if (!$results || empty($results)) {
            return redirect('/')->with('error', 'No data to export. Please perform a search first.');
        }

        $response = new StreamedResponse(function () use ($results) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $headers = ['Query', 'Title', 'Link', 'Snippet'];
            fputcsv($handle, $headers);

            foreach ($results as $row) {
                fputcsv($handle, [
                    $row['query'] ?? '',
                    $row['title'] ?? '',
                    $row['link'] ?? '',
                    $row['snippet'] ?? '',
                ]);
            }

            fclose($handle);
        });

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "search_{$timestamp}.csv";

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}\"");
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
