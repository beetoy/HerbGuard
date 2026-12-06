<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class HerbalScannerController extends Controller
{
    private $plantIdApiUrl;
    private $plantIdApiKey;
    
    public function __construct()
    {
        $this->plantIdApiUrl = config('services.plant_id.api_url');
        $this->plantIdApiKey = config('services.plant_id.api_key', '');
    }

    /**
     * Show the herbal scanner page
     */
    public function show()
    {
        return view('herbal-scanner');
    }

    /**
     * Upload and scan an image
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadAndScan(Request $request)
    {
        $imagePath = null;

        try {
            // Validate the image
            $request->validate([
                'image' => 'required|image|max:50240|mimes:jpeg,png,jpg,gif'
            ]);

            // Store the uploaded image on the configured private disk.
            try {
                $filename = uniqid('scan_', true) . '.' . $request->file('image')->getClientOriginalExtension();
                $imagePath = Storage::disk($this->privateDiskName())->putFileAs('scans', $request->file('image'), $filename);

                if (!$imagePath) {
                    throw new \Exception('Failed to store uploaded image.');
                }
            } catch (\Exception $e) {
                throw new \Exception('File storage failed: ' . $e->getMessage());
            }

            // Call AI API for plant detection
            try {
                $aiResult = $this->detectPlantWithAI($imagePath);
            } catch (\Exception $e) {
                Storage::disk($this->privateDiskName())->delete($imagePath);
                $imagePath = null;
                throw new \Exception('AI detection failed: ' . $e->getMessage());
            }

            if (!$aiResult['success']) {
                // Clean up the temp image
                Storage::disk($this->privateDiskName())->delete($imagePath);
                $imagePath = null;
                
                return response()->json([
                    'success' => false,
                    'message' => $aiResult['message'] ?? 'Could not detect plant from image',
                    'debug' => config('app.debug') ? $aiResult['message'] : null
                ], 400);
            }

            // Search for the plant in database
            try {
                $detectedName = $aiResult['plant_name'] ?? '';
                $scientificName = $aiResult['scientific_name'] ?? null;
                $confidence = $aiResult['confidence'] ?? 0;

                \Log::info('Plant scanner search started', [
                    'detected_name' => $detectedName,
                    'scientific_name' => $scientificName
                ]);

                // Try searching by common name first
                $plant = $this->searchPlant($detectedName);
                
                if ($plant) {
                    \Log::info('Plant found by common name: ' . $detectedName);
                }

                // If not found, try by scientific name with exact match first
                if (!$plant && $scientificName) {
                    \Log::debug('Searching plant by scientific name: ' . $scientificName);
                    
                    // Try exact match first
                    $plant = Plant::whereRaw('LOWER(scientific_name) = ?', [strtolower($scientificName)])
                        ->with('uses')
                        ->first();
                    
                    if ($plant) {
                        \Log::info('Plant found by exact scientific name: ' . $scientificName . ' -> ' . $plant->common_name);
                    } else {
                        // Try partial match
                        $plant = Plant::whereRaw('LOWER(scientific_name) LIKE ?', ['%' . strtolower($scientificName) . '%'])
                            ->with('uses')
                            ->orderByRaw('(SELECT COUNT(*) FROM plant_uses WHERE plant_uses.plant_id = plants.id) DESC')
                            ->first();
                        
                        if ($plant) {
                            \Log::info('Plant found by partial scientific name: ' . $scientificName . ' -> ' . $plant->common_name);
                        } else {
                            \Log::debug('No plant found for scientific name: ' . $scientificName);
                            // Log all similar scientific names from database for debugging
                            $similarPlants = Plant::whereRaw('LOWER(scientific_name) LIKE ?', ['%' . strtolower(explode(' ', $scientificName)[0]) . '%'])
                                ->pluck('scientific_name')
                                ->toArray();
                            if (count($similarPlants) > 0) {
                                \Log::debug('Similar plants in database:', ['plants' => $similarPlants]);
                            }
                        }
                    }
                }

                // If still not found, try searching by local name as fallback
                if (!$plant) {
                    \Log::debug('Searching plant by local name: ' . $detectedName);
                    
                    $plant = Plant::whereRaw('LOWER(local_name) = ?', [strtolower($detectedName)])
                        ->with('uses')
                        ->first();
                    
                    if (!$plant) {
                        $plant = Plant::whereRaw('LOWER(local_name) LIKE ?', ['%' . strtolower($detectedName) . '%'])
                            ->with('uses')
                            ->orderByRaw('(SELECT COUNT(*) FROM plant_uses WHERE plant_uses.plant_id = plants.id) DESC')
                            ->first();
                    }
                    
                    if ($plant) {
                        \Log::info('Plant found by local name: ' . $detectedName);
                    }
                }
                

            } catch (\Exception $e) {
                throw new \Exception('Plant search failed: ' . $e->getMessage());
            }

            // Prepare response
            try {
                $result = [
                    'success' => true,
                    'scanned_name' => $detectedName,
                    'confidence' => $confidence,
                    'image_path' => $imagePath,
                ];

                if ($plant) {
                    // Plant found in database - return database info
                    // Reload uses to ensure we get all of them
                    $plant->load('uses');
                    
                    $plantData = [
                        'id' => $plant->id,
                        'common_name' => $plant->common_name,
                        'scientific_name' => $plant->scientific_name,
                        'family' => $plant->family,
                        'local_name' => $plant->local_name,
                        'habit' => $plant->habit,
                        'regions' => $plant->regions,
                        'provinces' => $plant->provinces,
                        'usage_notes' => $plant->usage_notes,
                        'uses' => $plant->uses->map(function ($use) {
                            return [
                                'medicinal_use' => $use->medicinal_use,
                                'part_used' => $use->part_used,
                                'preparation' => $use->preparation,
                                'direction' => $use->direction,
                            ];
                        })->toArray(),
                    ];
                    
                    $result['plant'] = $plantData;

                    // Extract unique medicinal uses
                    $result['medicinal_uses'] = $plant->uses
                        ->pluck('medicinal_use')
                        ->unique()
                        ->values()
                        ->toArray();
                    
                    // Debug logging
                    \Log::debug('Plant uses loaded', [
                        'plant_name' => $plant->common_name,
                        'total_uses_count' => count($result['medicinal_uses']),
                        'uses' => $result['medicinal_uses'],
                        'raw_uses_count' => $plant->uses->count(),
                        'raw_uses' => $plant->uses->toArray()
                    ]);
                    
                    $result['found_in_database'] = true;
                } else {
                    // Plant identified by plant.id but NOT found in database.
                    // Use AI-assisted fallback guidance so the app still responds dynamically.
                    $fallbackGuidance = $this->generateFallbackGuidance($detectedName, $scientificName);
                    $fallbackUse = $this->buildFallbackUse($fallbackGuidance);

                    $result['plant'] = [
                        'id' => null,
                        'common_name' => $detectedName ?: 'Identified herb',
                        'scientific_name' => $scientificName,
                        'family' => 'Not available',
                        'local_name' => null,
                        'habit' => 'Not available',
                        'regions' => 'Not available',
                        'provinces' => 'Not available',
                        'usage_notes' => $fallbackGuidance['notes'] ?? 'Consult a healthcare professional before using this herb.',
                        'uses' => [$fallbackUse],
                    ];
                    $result['medicinal_uses'] = [$fallbackUse['medicinal_use']];
                    $result['found_in_database'] = false;
                    $result['source'] = $fallbackGuidance['source'] ?? 'fallback';
                    $result['ai_guidance'] = $fallbackGuidance;
                    $result['message'] = "Identified as '{$detectedName}'. Showing AI-assisted guidance because this herb has no local HerbGuard record yet.";
                }

                // Save scan to database
                try {
                    $this->saveScan(
                        $detectedName,
                        $scientificName ?? null,
                        $confidence,
                        $imagePath,
                        $plant?->id,
                        $result['medicinal_uses'][0] ?? null,
                        $result['found_in_database'],
                        $result
                    );
                } catch (\Exception $e) {
                    \Log::error('Failed to save scan to database: ' . $e->getMessage());
                    Storage::disk($this->privateDiskName())->delete($imagePath);
                    $imagePath = null;
                    $result['image_path'] = null;
                }

                return response()->json($result);
            } catch (\Exception $e) {
                throw new \Exception('Response creation failed: ' . $e->getMessage());
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid image file. Please upload a valid image (JPG, PNG, GIF) under 50MB.'
            ], 422);
        } catch (\Exception $e) {
            if ($imagePath !== null) {
                Storage::disk($this->privateDiskName())->delete($imagePath);
            }

            \Log::error('Scanner error: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while scanning the image.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Search for a plant by name in database
     * 
     * @param string $name
     * @return Plant|null
     */
    private function searchPlant($name)
    {
        $searchName = trim($name);
        $lowerSearchName = strtolower($searchName);
        
        \Log::debug('searchPlant called', ['name' => $searchName, 'lower' => $lowerSearchName]);
        
        // Priority 1: Exact match (case-insensitive) in common_name
        $plant = Plant::whereRaw('LOWER(common_name) = ?', [$lowerSearchName])
            ->with('uses')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by exact common name match', ['found_name' => $plant->common_name]);
            return $plant;
        }

        // Priority 2: Exact match in scientific_name
        $plant = Plant::whereRaw('LOWER(scientific_name) = ?', [$lowerSearchName])
            ->with('uses')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by exact scientific name match', ['found_name' => $plant->common_name]);
            return $plant;
        }

        // Priority 3: Exact match in local_name
        $plant = Plant::whereRaw('LOWER(local_name) = ?', [$lowerSearchName])
            ->with('uses')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by exact local name match', ['found_name' => $plant->common_name]);
            return $plant;
        }

        // Priority 4: Partial match in common_name - prefer plants with more uses
        $plant = Plant::whereRaw('LOWER(common_name) LIKE ?', ['%' . $lowerSearchName . '%'])
            ->with('uses')
            ->orderByRaw('(SELECT COUNT(*) FROM plant_uses WHERE plant_uses.plant_id = plants.id) DESC')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by partial common name match', ['found_name' => $plant->common_name, 'uses_count' => $plant->uses->count()]);
            return $plant;
        }

        // Priority 5: Partial match in scientific_name
        $plant = Plant::whereRaw('LOWER(scientific_name) LIKE ?', ['%' . $lowerSearchName . '%'])
            ->with('uses')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by partial scientific name match', ['found_name' => $plant->common_name]);
            return $plant;
        }

        // Priority 6: Partial match in local_name
        $plant = Plant::whereRaw('LOWER(local_name) LIKE ?', ['%' . $lowerSearchName . '%'])
            ->with('uses')
            ->first();

        if ($plant) {
            \Log::debug('Plant found by partial local name match', ['found_name' => $plant->common_name]);
            return $plant;
        }
        
        \Log::debug('Plant not found in any search', ['search_name' => $searchName]);
        return null;
    }

    /**
     * Call plant.id API for plant identification
     * 
     * @param string $imagePath - path relative to the configured storage disk
     * @return array
     */
    private function detectPlantWithAI($imagePath)
    {
        try {
            if (!$this->plantIdApiKey) {
                return [
                    'success' => false,
                    'message' => 'PLANT_ID_API_KEY is not configured'
                ];
            }

            // Get the image from storage directly
            try {
                if (strpos($imagePath, 'images/') === 0) {
                    $imageContent = file_get_contents(public_path($imagePath));
                } elseif (Storage::disk($this->privateDiskName())->exists($imagePath)) {
                    $imageContent = Storage::disk($this->privateDiskName())->get($imagePath);
                } elseif (Storage::disk('public')->exists($imagePath)) {
                    $imageContent = Storage::disk('public')->get($imagePath);
                } else {
                    throw new \Exception("Image file not found: {$imagePath}");
                }

                if (! is_string($imageContent) || $imageContent === '') {
                    throw new \Exception("Could not read image file");
                }
                
                $imageBase64 = base64_encode($imageContent);
            } catch (\Exception $e) {
                \Log::error('Image encoding error: ' . $e->getMessage());
                return [
                    'success' => false,
                    'message' => 'Could not process image file'
                ];
            }

            // Try different plant.id API endpoints
            $endpoints = [
                'https://plant.id/api/v3/identification',       // Correct v3 endpoint
                'https://plant.id/api/v3',                      // Alternative
                'https://api.plant.id/v2/identify',             // Fallback to v2
            ];

            $lastError = null;

            foreach ($endpoints as $endpoint) {
                try {
                    \Log::info('Trying plant.id endpoint: ' . $endpoint);

                    // Prepare request for plant.id v3 API
                    $payload = [
                        "images" => ["data:image/jpeg;base64," . $imageBase64],
                        "modifiers" => ["similar_images"],
                        "plant_language" => "en",
                        "plant_details" => ["common_names", "url", "wiki_description", "taxonomy", "edible_parts", "watering", "plant_care"]
                    ];

                    \Log::debug('Request payload keys: ' . implode(', ', array_keys($payload)));

                    // Send request to plant.id API
                    $response = Http::timeout(30)
                        ->post($endpoint, [
                            'api_key' => $this->plantIdApiKey,
                            ...$payload
                        ]);

                    $statusCode = $response->status();
                    \Log::info('plant.id API response status: ' . $statusCode . ' for endpoint: ' . $endpoint);
                    
                    $responseBody = $response->body();
                    \Log::debug('plant.id response (first 500 chars): ' . substr($responseBody, 0, 500));

                    if ($statusCode === 200 || $statusCode === 201) {
                        $data = $response->json();
                        
                        // Check for successful identification (v3 response format)
                        if (isset($data['result']['classification']['suggestions']) && count($data['result']['classification']['suggestions']) > 0) {
                            $suggestions = $data['result']['classification']['suggestions'];
                            $topResult = $suggestions[0];
                            
                            $plantName = $topResult['plant_name'] ?? 'Unknown Plant';
                            $scientificName = null;
                            
                            if (isset($topResult['plant_details']['common_names']) && is_array($topResult['plant_details']['common_names']) && count($topResult['plant_details']['common_names']) > 0) {
                                $plantName = $topResult['plant_details']['common_names'][0];
                            }
                            
                            // Extract scientific name from taxonomy - try multiple possible paths
                            if (isset($topResult['plant_details']['taxonomy'])) {
                                $taxonomy = $topResult['plant_details']['taxonomy'];
                                \Log::debug('taxonomy structure:', ['taxonomy' => $taxonomy]);
                                
                                // Try different field names
                                if (is_array($taxonomy)) {
                                    $scientificName = $taxonomy['scientific_name'] ?? $taxonomy['scientificName'] ?? null;
                                    if (!$scientificName && isset($taxonomy['genus']) && isset($taxonomy['species'])) {
                                        $scientificName = $taxonomy['genus'] . ' ' . $taxonomy['species'];
                                    }
                                } else if (is_string($taxonomy)) {
                                    // If taxonomy is just a string, it might be the scientific name
                                    $scientificName = $taxonomy;
                                }
                            }
                            
                            \Log::info('plant.id successfully identified plant: ' . $plantName . ($scientificName ? ' (' . $scientificName . ')' : ''));
                            \Log::debug('Scientific name extraction result', ['scientificName' => $scientificName, 'topResult' => $topResult]);
                            
                            return [
                                'success' => true,
                                'plant_name' => $plantName,
                                'scientific_name' => $scientificName,
                                'confidence' => $topResult['probability'] ?? 0.5,
                                'source' => 'plant.id'
                            ];
                        } elseif (isset($data['is_plant']) && $data['is_plant']) {
                            // v2 response format (fallback)
                            if (isset($data['suggestions']) && count($data['suggestions']) > 0) {
                                $topResult = $data['suggestions'][0];
                                
                                $plantName = $topResult['plant_name'] ?? 'Unknown Plant';
                                $scientificName = null;
                                
                                // In v2, plant_name might be the scientific name directly
                                // Check if it looks like a scientific name (Capitalized Lowercase format)
                                if (preg_match('/^[A-Z][a-z]+\s+[a-z]+/', $plantName)) {
                                    $scientificName = $plantName;
                                    \Log::debug('v2 response: plant_name appears to be scientific name: ' . $scientificName);
                                }
                                
                                // Try to extract common names from plant_details if available
                                if (isset($topResult['plant_details']['common_names']) && is_array($topResult['plant_details']['common_names']) && count($topResult['plant_details']['common_names']) > 0) {
                                    $plantName = $topResult['plant_details']['common_names'][0];
                                }
                                
                                // Extract scientific name from taxonomy if available and not already extracted
                                if (!$scientificName && isset($topResult['plant_details']['taxonomy'])) {
                                    $taxonomy = $topResult['plant_details']['taxonomy'];
                                    \Log::debug('v2 taxonomy structure:', ['taxonomy' => $taxonomy]);
                                    
                                    if (is_array($taxonomy)) {
                                        $scientificName = $taxonomy['scientific_name'] ?? $taxonomy['scientificName'] ?? null;
                                        if (!$scientificName && isset($taxonomy['genus']) && isset($taxonomy['species'])) {
                                            $scientificName = $taxonomy['genus'] . ' ' . $taxonomy['species'];
                                        }
                                    } else if (is_string($taxonomy)) {
                                        $scientificName = $taxonomy;
                                    }
                                }
                                
                                \Log::info('plant.id successfully identified plant (v2 format): ' . $plantName . ($scientificName ? ' (' . $scientificName . ')' : ''));
                                \Log::debug('v2 Scientific name extraction result', ['scientificName' => $scientificName, 'plantName' => $plantName]);
                                
                                return [
                                    'success' => true,
                                    'plant_name' => $plantName,
                                    'scientific_name' => $scientificName,
                                    'confidence' => $topResult['probability'] ?? $topResult['similar_images'] ?? 0.5,
                                    'source' => 'plant.id'
                                ];
                            }
                        }
                    }
                    
                    $lastError = 'Status: ' . $statusCode . ' - ' . substr($responseBody, 0, 100);
                    \Log::debug('Endpoint ' . $endpoint . ' returned ' . $statusCode);
                    
                } catch (\Exception $e) {
                    $lastError = $e->getMessage();
                    \Log::debug('Exception for endpoint ' . $endpoint . ': ' . $e->getMessage());
                    continue;
                }
            }

            // If all endpoints failed
            \Log::error('All plant.id API endpoints failed. Last error: ' . $lastError);
            
            // Log the API key status for debugging
            \Log::info('plant.id API Key configured: ' . (!empty($this->plantIdApiKey) ? 'YES (length: ' . strlen($this->plantIdApiKey) . ')' : 'NO'));
            \Log::info('plant.id API URL: ' . $this->plantIdApiUrl);
            
            return [
                'success' => false,
                'message' => 'Plant identification failed - the plant.id API key appears to be invalid. Please verify your PLANT_ID_API_KEY in the .env file. Error: ' . $lastError
            ];

        } catch (\Exception $e) {
            \Log::error('Plant identification exception: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Plant identification service error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Generate dynamic fallback guidance when the local dataset does not contain the identified plant.
     */
    private function generateFallbackGuidance(string $plantName, ?string $scientificName = null): array
    {
        $apiKey = config('services.gemini.api_key');

        if (!$apiKey) {
            return [
                'source' => 'default',
                'duration' => 7,
                'frequency' => 'twice_daily',
                'notes' => 'Please consult a healthcare professional for personalized guidance about ' . ($scientificName ?: $plantName) . '.'
            ];
        }

        try {
            $plantNameJson = json_encode($plantName, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $scientificNameJson = json_encode($scientificName, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $prompt = "You are HerbGuard's cautious herbal intake assistant. Create a conservative, non-prescriptive intake reminder suggestion for an adult user when the local plant database has no matching record.\n"
                . "Common name: {$plantNameJson}\n"
                . "Scientific name: {$scientificNameJson}\n\n"
                . "Return only one valid JSON object with exactly these fields:\n"
                . "- duration: integer from 7 to 30. Use 7 when evidence is limited or safety is uncertain.\n"
                . "- frequency: one of once_daily, twice_daily, thrice_daily, every_other_day, alternate_days. Prefer once_daily or twice_daily unless the plant is commonly used more often.\n"
                . "- notes: A brief safety note (up to 250 characters). Briefly mention any known specific precautions for this plant. Always include a brief disclaimer to consult a healthcare professional.\n\n"
                . "Do not diagnose, promise cures, give exact dosage amounts, or recommend use for children, pregnancy, chronic illness, or emergency symptoms.\n"
                . "Do not include markdown, code fences, explanations, or extra text.";

            $response = $this->callGeminiGenerateWithRetry($apiKey, $prompt);
            $data = $response->successful() ? $response->json() : null;
            $suggestions = [];

            if (is_array($data)) {
                $suggestions = $this->parseGeminiResponse($data);
            }

            if (is_array($data) && $this->isGeminiTruncated($data) && !isset($suggestions['duration'], $suggestions['frequency'], $suggestions['notes'])) {
                $retryPrompt = "The previous response was cut off. Continue the JSON object and return only valid JSON with duration, frequency, and notes. Partial output:\n" . ($data['candidates'][0]['content']['parts'][0]['text'] ?? '');
                $retryResponse = $this->callGeminiGenerateWithRetry($apiKey, $retryPrompt);

                if ($retryResponse->successful()) {
                    $suggestions = $this->parseGeminiResponse($retryResponse->json());
                    $suggestions = $this->sanitizeGeminiSuggestions($suggestions);
                }
            }

            $suggestions = $this->sanitizeGeminiSuggestions($suggestions);

            if (!empty($suggestions) && isset($suggestions['duration'], $suggestions['frequency'])) {
                return [
                    'source' => 'ai',
                    'duration' => intval($suggestions['duration']) ?: 7,
                    'frequency' => $suggestions['frequency'],
                    'notes' => ($suggestions['notes'] ?? '') ?: 'Consult a healthcare professional for personalized guidance.'
                ];
            }
        } catch (\Exception $e) {
            \Log::warning('AI fallback guidance generation failed: ' . $e->getMessage());
        }

        return [
            'source' => 'default',
            'duration' => 7,
            'frequency' => 'twice_daily',
            'notes' => 'Consult a healthcare professional for personalized guidance about ' . ($scientificName ?: $plantName) . '.'
        ];
    }

    private function buildFallbackUse(array $guidance): array
    {
        $duration = max(7, min(30, intval($guidance['duration'] ?? 7)));
        $frequency = $this->humanizeFrequency($guidance['frequency'] ?? 'once_daily');
        $notes = $guidance['notes'] ?? 'Consult a healthcare professional before using this herb.';

        return [
            'medicinal_use' => 'AI-assisted general guidance',
            'part_used' => 'Verify before use',
            'preparation' => 'Confirm the plant identity and avoid self-treatment without professional guidance.',
            'direction' => "If appropriate, track conservatively for {$duration} days, {$frequency}. {$notes}",
        ];
    }

    private function humanizeFrequency(string $frequency): string
    {
        return match ($frequency) {
            'once_daily' => 'once daily',
            'twice_daily' => 'twice daily',
            'thrice_daily' => 'three times daily',
            'every_other_day', 'alternate_days' => 'every other day',
            default => 'once daily',
        };
    }

    private function callGeminiGenerateWithRetry(string $apiKey, string $prompt, int $maxRetries = 3)
    {
        $lastResponse = null;
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = $this->callGeminiGenerate($apiKey, $prompt);

                if (in_array($response->status(), [503, 429])) {
                    $lastResponse = $response;
                    if ($attempt < $maxRetries) {
                        usleep(pow(2, $attempt) * 1000 * 1000);
                        continue;
                    }
                } else {
                    return $response;
                }
            } catch (\Exception $e) {
                $lastException = $e;
                if ($attempt < $maxRetries) {
                    usleep(pow(2, $attempt) * 1000 * 1000);
                }
            }
        }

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
                'contents' => [[
                    'parts' => [['text' => $prompt]]
                ]],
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

        $cleaned = $this->cleanGeminiContent($content);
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

    /**
     * Mock plant detection for development/testing
     * Returns a random herb from database
     * 
     * @return string
     */
    private function mockPlantDetection()
    {
        $plants = Plant::inRandomOrder()->limit(1)->pluck('common_name')->first();
        return $plants ?? 'Turmeric';
    }

    /**
     * Get plant details by ID
     * 
     * @param int $plantId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPlantDetails($plantId)
    {
        try {
            $plant = Plant::with('uses')->findOrFail($plantId);

            return response()->json([
                'success' => true,
                'plant' => [
                    'id' => $plant->id,
                    'common_name' => $plant->common_name,
                    'scientific_name' => $plant->scientific_name,
                    'family' => $plant->family,
                    'local_name' => $plant->local_name,
                    'habit' => $plant->habit,
                    'regions' => $plant->regions,
                    'provinces' => $plant->provinces,
                    'uses' => $plant->uses->map(function ($use) {
                        return [
                            'medicinal_use' => $use->medicinal_use,
                            'part_used' => $use->part_used,
                            'preparation' => $use->preparation,
                            'direction' => $use->direction,
                        ];
                    })->toArray(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Plant not found'
            ], 404);
        }
    }

    /**
     * Save scan record to database
     * 
     * @param string $scannedName
     * @param string|null $scientificName
     * @param float $confidence
     * @param string $imagePath
     * @param int|null $plantId
     * @param string|null $medicinalUse
     * @param bool $foundInDatabase
     * @param array $scanData
     * @return Scan
     */
    private function saveScan($scannedName, $scientificName, $confidence, $imagePath, $plantId, $medicinalUse, $foundInDatabase, $scanData)
    {
        $userId = auth()->id();

        $query = Scan::where('user_id', $userId);
        
        if ($plantId) {
            $query->where('plant_id', $plantId);
        } elseif ($scientificName) {
            $query->where('scientific_name', $scientificName);
        } else {
            $query->where('scanned_name', $scannedName);
        }

        $existingScan = $query->first();

        if ($existingScan) {
            // Delete old image if it exists and is different
            if ($existingScan->image_path && $existingScan->image_path !== $imagePath) {
                try {
                    if (strpos($existingScan->image_path, 'images/') === 0) {
                        $filePath = public_path($existingScan->image_path);
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    } elseif (Storage::disk($this->privateDiskName())->exists($existingScan->image_path)) {
                        Storage::disk($this->privateDiskName())->delete($existingScan->image_path);
                    } else {
                        Storage::disk('public')->delete($existingScan->image_path);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Could not delete old image file during scan update: ' . $e->getMessage());
                }
            }

            $existingScan->update([
                'scanned_name' => $scannedName,
                'scientific_name' => $scientificName,
                'confidence' => max($existingScan->confidence, $confidence),
                'image_path' => $imagePath,
                'medicinal_use' => $medicinalUse,
                'found_in_database' => $foundInDatabase,
                'scan_data' => $scanData,
            ]);

            return $existingScan;
        }

        $scan = Scan::create([
            'user_id' => $userId,
            'plant_id' => $plantId,
            'scanned_name' => $scannedName,
            'scientific_name' => $scientificName,
            'confidence' => $confidence,
            'image_path' => $imagePath,
            'medicinal_use' => $medicinalUse,
            'found_in_database' => $foundInDatabase,
            'scan_data' => $scanData,
        ]);

        return $scan;
    }

    /**
     * Get user's scan history
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUserScans(Request $request)
    {
        try {
            $userId = auth()->id();
            $limit = $request->query('limit', 50);
            $page = $request->query('page', 1);

            $scans = Scan::where('user_id', $userId)
                ->with('plant')
                ->orderBy('created_at', 'desc')
                ->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'data' => $scans->items(),
                'pagination' => [
                    'total' => $scans->total(),
                    'per_page' => $scans->perPage(),
                    'current_page' => $scans->currentPage(),
                    'last_page' => $scans->lastPage(),
                    'has_more' => $scans->hasMorePages(),
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching user scans: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching scan history'
            ], 500);
        }
    }

    /**
     * Delete a scan
     * 
     * @param int $scanId
     * @return \Illuminate\Http\JsonResponse
     */
    public function serveScanImage(Scan $scan)
    {
        if ($scan->user_id !== auth()->id()) {
            abort(403);
        }

        if (!$scan->image_path) {
            abort(404);
        }

        if (strpos($scan->image_path, 'images/') === 0) {
            $fullPath = public_path($scan->image_path);
            if (! file_exists($fullPath)) {
                abort(404);
            }

            return response()->file($fullPath);
        }

        $privateDisk = Storage::disk($this->privateDiskName());
        if ($privateDisk->exists($scan->image_path)) {
            return $privateDisk->response($scan->image_path);
        }

        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists($scan->image_path)) {
            return $publicDisk->response($scan->image_path);
        }

        abort(404);
    }

    public function deleteScan($scanId)
    {
        try {
            $scan = Scan::where('id', $scanId)
                ->where('user_id', auth()->id())
                ->firstOrFail();

            // Delete the image file if it exists
            if ($scan->image_path) {
                try {
                    if (strpos($scan->image_path, 'images/') === 0) {
                        $filePath = public_path($scan->image_path);
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    } elseif (Storage::disk($this->privateDiskName())->exists($scan->image_path)) {
                        Storage::disk($this->privateDiskName())->delete($scan->image_path);
                    } else {
                        Storage::disk('public')->delete($scan->image_path);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Could not delete image file: ' . $e->getMessage());
                }
            }

            $scan->delete();

            return response()->json([
                'success' => true,
                'message' => 'Scan deleted successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Error deleting scan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error deleting scan'
            ], 500);
        }
    }

    private function privateDiskName(): string
    {
        return (string) config('filesystems.private_disk', 'local');
    }
}
