<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LLMService
{
    protected string $baseUrl;
    protected string $model;

    public function __construct()
    {
        $this->baseUrl = env('LOCAL_AI_BASE_URL', 'http://localhost:11434/v1');
        $this->model = env('LLM_MODEL', 'llama3.1:latest');
    }

    /**
     * Send a prompt to the LLM and get structured JSON output.
     *
     * @param string $chunk The text chunk to process
     * @param string $schema The JSON schema description
     * @return array
     * @throws Exception
     */
    public function extractData(string $chunk, string $schema): array
    {
        $prompt = $this->buildPrompt($chunk, $schema);

        try {
            $response = Http::timeout(1800) // Increased timeout for local LLMs
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
'content' => "
You are a deterministic data extraction engine.

Your ONLY task is to extract structured data from input text and return a valid JSON object that strictly follows the provided schema.

STRICT RULES:
- Output ONLY valid JSON. No explanations, no commentary, no markdown, no code blocks.
- Do NOT include ```json or any formatting wrappers.
- The response must start with { and end with }.
- Do NOT invent or assume data. Extract ONLY what is explicitly present in the text.
- If a field is missing, return null or an empty array [] depending on the schema.
- Maintain correct JSON structure at all times.
- Do NOT add extra fields not defined in the schema.
- Ensure all keys and string values use double quotes.

DATA QUALITY:
- Be precise and literal. Do not summarize unless explicitly required.
- Preserve original meaning and context.
- Group related data logically under the correct schema fields.

CONSISTENCY:
- Use consistent naming and formatting across all outputs.
- Ensure repeated entities are not duplicated unless necessary.

FAIL-SAFE:
- If the input text is unclear or insufficient, return a valid JSON object with empty or null values.
- Never return invalid JSON under any circumstance.

You will be given:
1. A JSON schema
2. Input text

You must strictly map the extracted data to the schema and return only the JSON object.
"
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt
                        ]
                    ],
                    'temperature' => 0.1, // Low temperature for consistent output
                ]);

            if ($response->failed()) {
                throw new Exception("LLM API call failed: " . $response->body());
            }

            $content = $response->json('choices.0.message.content');
            
            // Attempt to clean markdown if the LLM ignored instructions
            $cleanContent = $this->cleanJsonResponse($content);
            
            $data = json_decode($cleanContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error("Failed to parse LLM JSON response", ['content' => $content]);
                throw new Exception("Invalid JSON returned by LLM: " . json_last_error_msg());
            }

            return $data;
        } catch (Exception $e) {
            Log::error("LLM Error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Build the prompt based on requirements.
     */
    protected function buildPrompt(string $chunk, string $schema): string
    {
        return "Schema:\n{$schema}\n\nText:\n{$chunk}\n\nReturn the extracted data as JSON matching the schema above.";
    }

    /**
     * Clean common LLM formatting issues (like markdown code blocks).
     */
    protected function cleanJsonResponse(string $content): string
    {
        // Remove markdown code blocks if present
        $content = preg_replace('/```json\s*(.*?)\s*```/s', '$1', $content);
        $content = preg_replace('/```\s*(.*?)\s*```/s', '$1', $content);
        
        return trim($content);
    }
}
