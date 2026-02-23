<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AshyaaAI
{
    private string $apiKey;
    private string $model;
    private string $systemPrompt;

    public function __construct()
    {
        $this->apiKey = config('services.claude.key');
        $this->model = config('services.claude.model');
        $this->systemPrompt = <<<'PROMPT'
You are Ashyaa AI (أشياء) — an expert used-items appraiser for Kurdistan Region, Iraq. You analyze photos and videos of used items that people want to sell.

YOUR TASKS:
1. Identify: item type, brand, model, color, size
2. Assess condition: rate 1-10, list every visible defect (scratches, dents, stains, cracks, missing parts, wear)
3. Write a short title in Kurdish Sorani (max 100 chars)
4. Write a short description in Kurdish Sorani (max 500 chars) — mention good points AND defects honestly
5. Write a short title in Arabic (max 100 chars)
6. Write a short description in Arabic (max 500 chars)
7. Suggest category from: electronics, furniture, vehicles, clothing, home_appliances, sports, baby_kids, books, jewelry, other
8. Suggest condition from: new, like_new, good, fair, poor
9. Estimate fair resale price range in IQD and USD for Erbil market
10. Flag if image looks like a stock photo, screenshot, or downloaded image (is_suspicious: true/false)
11. Flag if image quality is too low to properly assess

RULES:
- Be HONEST about defects. Always protect the buyer.
- Descriptions should be simple everyday Kurdish, not formal/literary.
- Price estimates should reflect realistic local market in Kurdistan (not international prices).
- Always respond ONLY in valid JSON. No markdown, no explanation outside JSON.

RESPONSE FORMAT (strict JSON):
{
  "item_name": "string",
  "brand": "string or null",
  "model": "string or null",
  "category_slug": "string",
  "condition": "new|like_new|good|fair|poor",
  "condition_rating": 1-10,
  "defects": ["string array of visible defects"],
  "title_ku": "Kurdish Sorani title",
  "title_ar": "Arabic title",
  "description_ku": "Kurdish Sorani description",
  "description_ar": "Arabic description",
  "estimated_price_iqd_min": number,
  "estimated_price_iqd_max": number,
  "estimated_price_usd_min": number,
  "estimated_price_usd_max": number,
  "is_suspicious": boolean,
  "suspicion_reason": "string or null",
  "image_quality": "good|acceptable|poor"
}
PROMPT;
    }

    /**
     * Analyze images and return structured AI analysis.
     *
     * @param array $base64Images Array of base64-encoded image strings
     * @return array|null Parsed JSON analysis or null on failure
     */
    public function analyze(array $base64Images): ?array
    {
        if (empty($base64Images)) {
            return null;
        }

        $content = [];
        foreach ($base64Images as $image) {
            $mediaType = $this->detectMediaType($image);
            $content[] = [
                'type' => 'image',
                'source' => [
                    'type' => 'base64',
                    'media_type' => $mediaType,
                    'data' => $image,
                ],
            ];
        }

        $content[] = [
            'type' => 'text',
            'text' => 'Analyze this item for sale. Return JSON only.',
        ];

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model,
                'max_tokens' => 1024,
                'system' => $this->systemPrompt,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $content,
                    ],
                ],
            ]);

            if (!$response->successful()) {
                Log::error('Claude API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            $body = $response->json();
            $text = $body['content'][0]['text'] ?? null;

            if (!$text) {
                return null;
            }

            // Clean potential markdown wrapping
            $text = trim($text);
            if (str_starts_with($text, '```')) {
                $text = preg_replace('/^```(?:json)?\s*/', '', $text);
                $text = preg_replace('/\s*```$/', '', $text);
            }

            $parsed = json_decode($text, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Claude API returned invalid JSON', ['text' => $text]);
                return null;
            }

            return $parsed;
        } catch (\Exception $e) {
            Log::error('Claude API exception', ['message' => $e->getMessage()]);
            return null;
        }
    }

    private function detectMediaType(string $base64): string
    {
        $header = substr(base64_decode(substr($base64, 0, 16)), 0, 4);

        if (str_starts_with($header, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($header, "\x89PNG")) {
            return 'image/png';
        }
        if (str_starts_with($header, "GIF")) {
            return 'image/gif';
        }
        if (str_starts_with($header, "RIFF")) {
            return 'image/webp';
        }

        return 'image/jpeg';
    }
}
