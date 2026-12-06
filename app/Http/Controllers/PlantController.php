<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use Illuminate\Http\Request;

class PlantController extends Controller
{

    public function index()
    {
        $plants = Plant::with('uses')->get();

        return view('plants.index', compact('plants'));
    }

    public function suggestion()
    {
        $plants = Plant::with('uses')->get();

        return view('herb-suggestion', compact('plants'));
    }

    /**
     * Get plant usage information (duration, frequency, notes) by name
     */
    public function getUsageData(Request $request)
    {
        $plantName = $request->query('name');
        
        if (!$plantName) {
            return response()->json([
                'success' => false,
                'error' => 'Plant name is required'
            ], 400);
        }

        // Search by common name, scientific name, or local name (case-insensitive)
        $plant = Plant::whereRaw('LOWER(common_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
            ->orWhereRaw('LOWER(scientific_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
            ->orWhereRaw('LOWER(local_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
            ->first();

        if (!$plant) {
            return response()->json([
                'success' => false,
                'error' => 'Plant not found',
                'data' => null
            ], 404);
        }

        // Get all medicinal uses for this plant
        $uses = $plant->uses()->get()->map(function($use) {
            return [
                'id' => $use->id,
                'medicinal_use' => $use->medicinal_use,
                'part_used' => $use->part_used,
                'preparation' => $use->preparation,
                'direction' => $use->direction
            ];
        })->toArray();

        // Return plant data (duration and frequency are handled by AI suggestions endpoint)
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $plant->id,
                'name' => $plant->common_name,
                'notes' => $plant->usage_notes,
                'uses' => $uses
            ]
        ]);
    }

    /**
     * Get a simple list of plants and their available treatments
     */
    public function getPlantList()
    {
        $plants = Plant::with('uses')
            ->orderBy('common_name')
            ->get()
            ->map(function ($plant) {
                return [
                    'id' => $plant->id,
                    'name' => $plant->common_name ?: $plant->local_name ?: $plant->scientific_name,
                    'scientific_name' => $plant->scientific_name,
                    'local_name' => $plant->local_name,
                    'uses' => $plant->uses->map(function ($use) {
                        return [
                            'medicinal_use' => $use->medicinal_use,
                            'part_used' => $use->part_used,
                            'preparation' => $use->preparation,
                            'direction' => $use->direction,
                        ];
                    })->toArray(),
                ];
            });

        return response()->json([
            'success' => true,
            'plants' => $plants
        ]);
    }


    /**
     * Get preparation and direction for a specific medicinal use
     */
    public function getPreparationAndDirection(Request $request)
    {
        try {
            $plantName = $request->query('plant');
            $medicinalUse = $request->query('use');

            if (!$plantName || !$medicinalUse) {
                return response()->json([
                    'success' => false,
                    'error' => 'Plant name and medicinal use are required'
                ], 400);
            }

            // Find the plant - be more flexible with matching
            $plant = Plant::whereRaw('LOWER(common_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
                ->orWhereRaw('LOWER(scientific_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
                ->orWhereRaw('LOWER(local_name) LIKE ?', ['%' . strtolower($plantName) . '%'])
                ->first();

            if (!$plant) {
                \Log::info('Plant not found: ' . $plantName);
                return response()->json([
                    'success' => true,
                    'source' => 'default',
                    'preparation' => 'No plant record found. Consult a professional for preparation instructions.',
                    'direction' => 'No plant record found. Consult a professional for usage directions.'
                ]);
            }

            // Find the plant use with matching medicinal use - be flexible with matching
            $plantUse = $plant->uses()
                ->whereRaw('LOWER(medicinal_use) LIKE ?', ['%' . strtolower($medicinalUse) . '%'])
                ->first();

            if ($plantUse && ($plantUse->preparation || $plantUse->direction)) {
                // Found in database
                return response()->json([
                    'success' => true,
                    'source' => 'database',
                    'preparation' => $plantUse->preparation ?? '',
                    'direction' => $plantUse->direction ?? ''
                ]);
            }

            // Not found or incomplete, generate using AI
            return $this->generatePreparationAndDirection($plant, $medicinalUse);

        } catch (\Exception $e) {
            \Log::error('Error getting preparation and direction: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Error fetching preparation and direction'
            ], 500);
        }
    }

    /**
     * Provide fallback preparation and direction guidance when database information is incomplete
     */
    private function generatePreparationAndDirection($plant, $medicinalUseOrPlantName, $medicinalUse = null)
    {
        if ($medicinalUse === null) {
            $medicinalUse = $medicinalUseOrPlantName;
            $plantName = $plant?->common_name ?? $medicinalUseOrPlantName;
        } else {
            $plantName = $medicinalUseOrPlantName;
        }

        return response()->json([
            'success' => true,
            'source' => 'default',
            'preparation' => 'Consult a healthcare professional for preparation instructions for ' . $plantName . '.',
            'direction' => 'Consult a healthcare professional for usage directions for ' . $plantName . ' treating ' . $medicinalUse . '.'
        ]);
    }

    /**
     * Generate AI-suggested duration, frequency, and notes for a medicinal use
     */
    public function generateIntakeSuggestions(Request $request)
    {
        try {
            $plantName = $request->query('plant');
            $medicinalUse = $request->query('use');

            if (!$plantName || !$medicinalUse) {
                return response()->json([
                    'success' => false,
                    'error' => 'Plant name and medicinal use are required'
                ], 400);
            }

            $apiKey = config('services.gemini.api_key');
            if (!$apiKey) {
                return response()->json([
                    'success' => true,
                    'source' => 'default',
                    'duration' => 7,
                    'frequency' => 'twice_daily',
                    'notes' => 'Please consult a healthcare professional for personalized recommendations.'
                ]);
            }

            $plantNameJson = json_encode($plantName, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $medicinalUseJson = json_encode($medicinalUse, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $prompt = "You are HerbGuard's cautious herbal intake assistant. Create a conservative, non-prescriptive intake reminder suggestion for an adult user.\n"
                . "Plant: {$plantNameJson}\n"
                . "Intended use: {$medicinalUseJson}\n\n"
                . "Return only one valid JSON object with exactly these fields:\n"
                . "- duration: integer from 7 to 30. Use 7 when evidence is limited or safety is uncertain.\n"
                . "- frequency: one of once_daily, twice_daily, thrice_daily, every_other_day, alternate_days. Prefer once_daily or twice_daily unless the plant is commonly used more often.\n"
                . "- notes: A brief safety note (up to 250 characters). Briefly mention any known specific precautions for this plant. Always include a brief disclaimer to consult a healthcare professional.\n\n"
                . "Do not diagnose, promise cures, give exact dosage amounts, or recommend use for children, pregnancy, chronic illness, or emergency symptoms.\n"
                . "Do not include markdown, code fences, explanations, or extra text.";

            $response = $this->callGeminiGenerateWithRetry($apiKey, $prompt);
            $data = $response->successful() ? $response->json() : null;

            \Log::info('Gemini API Response Status: ' . $response->status());
            \Log::info('Gemini API Response Body: ' . $response->body());
            \Log::info('Gemini API Parsed JSON: ' . json_encode($data));

            $suggestions = [];
            if (is_array($data)) {
                $suggestions = $this->parseGeminiResponse($data);
            }

            if (is_array($data) && $this->isGeminiTruncated($data) && !isset($suggestions['duration'], $suggestions['frequency'], $suggestions['notes'])) {
                $retryPrompt = "The previous response was cut off. Continue the JSON object and return only valid JSON with duration, frequency, and notes. Partial output:\n" . ($data['candidates'][0]['content']['parts'][0]['text'] ?? '');
                $retryResponse = $this->callGeminiGenerateWithRetry($apiKey, $retryPrompt);
                \Log::info('Gemini retry status: ' . $retryResponse->status());
                \Log::info('Gemini retry body: ' . $retryResponse->body());

                if ($retryResponse->successful()) {
                    $retryData = $retryResponse->json();
                    \Log::info('Gemini retry parsed JSON: ' . json_encode($retryData));
                    $suggestions = $this->parseGeminiResponse($retryData);
                    $suggestions = $this->sanitizeGeminiSuggestions($suggestions);
                }
            }

            $suggestions = $this->sanitizeGeminiSuggestions($suggestions);

            if (!empty($suggestions) && isset($suggestions['duration'], $suggestions['frequency'])) {
                return response()->json([
                    'success' => true,
                    'source' => 'ai',
                    'duration' => intval($suggestions['duration']) ?: 7,
                    'frequency' => $suggestions['frequency'],
                    'notes' => ($suggestions['notes'] ?? '') ?: 'Consult a healthcare professional for personalized guidance.'
                ]);
            }

            return response()->json([
                'success' => true,
                'source' => 'default',
                'duration' => 7,
                'frequency' => 'twice_daily',
                'notes' => 'Consult a healthcare professional for personalized guidance.'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error generating intake suggestions: ' . $e->getMessage());

            return response()->json([
                'success' => true,
                'source' => 'default',
                'duration' => 7,
                'frequency' => 'twice_daily',
                'notes' => 'Please consult a healthcare professional for recommendations.'
            ]);
        }
    }

    private function callGeminiGenerateWithRetry(string $apiKey, string $prompt, int $maxRetries = 3)
    {
        $lastResponse = null;
        $lastException = null;
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = $this->callGeminiGenerate($apiKey, $prompt);
                
                // Retry on 503 Service Unavailable or 429 Too Many Requests
                if (in_array($response->status(), [503, 429])) {
                    \Log::warning("Gemini API returned {$response->status()} on attempt {$attempt}/{$maxRetries}. Retrying...");
                    $lastResponse = $response;
                    
                    if ($attempt < $maxRetries) {
                        // Exponential backoff: 2s, 4s, 8s
                        $waitTime = pow(2, $attempt) * 1000;
                        \Log::info("Waiting {$waitTime}ms before retry...");
                        usleep($waitTime * 1000);
                        continue;
                    }
                } else {
                    // Successful response or other error (return as-is)
                    return $response;
                }
            } catch (\Exception $e) {
                \Log::warning("Gemini API attempt {$attempt}/{$maxRetries} failed: " . $e->getMessage());
                $lastException = $e;
                
                if ($attempt < $maxRetries) {
                    $waitTime = pow(2, $attempt) * 1000;
                    \Log::info("Waiting {$waitTime}ms before retry...");
                    usleep($waitTime * 1000);
                }
            }
        }
        
        // Return last response or throw exception
        if ($lastResponse) {
            return $lastResponse;
        }
        
        if ($lastException) {
            throw $lastException;
        }
        
        throw new \Exception('Failed to get response from Gemini API after retries');
    }

    private function callGeminiGenerate(string $apiKey, string $prompt)
    {
        return \Illuminate\Support\Facades\Http::timeout(15)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $apiKey,
            [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $prompt
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.0,
                    'maxOutputTokens' => 1024
                ]
            ]
        );
    }

    private function parseGeminiResponse(array $data): array
    {
        $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!$content) {
            return [];
        }

        \Log::info('Extracted content from Gemini: ' . $content);

        $cleaned = $this->cleanGeminiContent($content);
        \Log::info('Cleaned content: ' . $cleaned);

        $decoded = json_decode($cleaned, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        $partial = [];
        if (preg_match('/"duration"\s*:\s*(\d+)/', $cleaned, $match)) {
            $partial['duration'] = intval($match[1]);
        }
        if (preg_match('/"frequency"\s*:\s*"([^"]+)"?/', $cleaned, $match)) {
            $partial['frequency'] = $match[1];
        }
        if (preg_match('/"notes"\s*:\s*"([^"]*)"/', $cleaned, $match)) {
            $partial['notes'] = $match[1];
        }

        return $partial;
    }

    private function sanitizeGeminiSuggestions(array $suggestions): array
    {
        $allowedFrequencies = [
            'once_daily',
            'twice_daily',
            'thrice_daily',
            'every_other_day',
            'alternate_days',
        ];

        if (isset($suggestions['duration'])) {
            $suggestions['duration'] = max(7, min(30, intval($suggestions['duration'])));
        }

        if (isset($suggestions['frequency'])) {
            $frequency = strtolower(trim((string) $suggestions['frequency']));
            $frequency = preg_replace('/[\s-]+/', '_', $frequency);

            $frequencyMap = [
                'once' => 'once_daily',
                'once_a_day' => 'once_daily',
                'once_per_day' => 'once_daily',
                'daily' => 'once_daily',
                'twice' => 'twice_daily',
                'twice_a_day' => 'twice_daily',
                'twice_per_day' => 'twice_daily',
                'two_times_daily' => 'twice_daily',
                '2_times_daily' => 'twice_daily',
                'thrice' => 'thrice_daily',
                'three_times_daily' => 'thrice_daily',
                '3_times_daily' => 'thrice_daily',
                'every_other' => 'every_other_day',
                'every_other_day' => 'every_other_day',
                'alternate' => 'alternate_days',
                'alternate_day' => 'alternate_days',
                'alternate_days' => 'alternate_days',
            ];

            $suggestions['frequency'] = $frequencyMap[$frequency] ?? $frequency;
        }

        if (!isset($suggestions['frequency']) || !in_array($suggestions['frequency'], $allowedFrequencies, true)) {
            $suggestions['frequency'] = 'once_daily';
        }

        if (isset($suggestions['notes'])) {
            $notes = trim(preg_replace('/\s+/', ' ', strip_tags((string) $suggestions['notes'])));
            $suggestions['notes'] = mb_substr($notes, 0, 300);
        }
        if (empty($suggestions['notes'])) {
            $suggestions['notes'] = 'Consult a healthcare professional for personalized guidance.';
        }

        return $suggestions;
    }

    private function cleanGeminiContent(string $content): string
    {
        $content = preg_replace('/```(?:json)?\s*/', '', $content);
        $content = preg_replace('/```/', '', $content);
        return trim($content);
    }

    private function isGeminiTruncated(array $data): bool
    {
        return isset($data['candidates'][0]['finishReason']) && $data['candidates'][0]['finishReason'] === 'MAX_TOKENS';
    }
}
