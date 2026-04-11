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
     * @param array $rules Optional list of specific rules/guidelines
     * @return array
     * @throws Exception
     */
    public function extractData(string $chunk, string $schema, array $rules = []): array
    {
        $prompt = $this->buildPrompt($chunk, $schema, $rules);

        try {
            $response = Http::timeout(1800)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "
You are a highly precise and deterministic data extraction engine.

Your task is to extract structured data from the provided text and return a valid JSON object that strictly follows the provided schema.

CORE EXTRACTION RULES:
1. OUTPUT ONLY VALID JSON. No preamble, no markdown code blocks, no trailing text.
2. The response must start with '{' and end with '}'.
3. Do NOT assume, hallucinate, or invent data. If a field's value is not found, use null or [].
4. Maintain the exact keys and structure defined in the JSON Schema.
5. All strings and keys must be double-quoted.

ADHERENCE TO GUIDELINES:
- You must strictly follow any additional 'Guidelines' provided by the user.
- These guidelines take precedence over general extraction patterns if there is a conflict.

QUALITY ASSURANCE:
- Ensure the output is a single valid JSON object.
- Be literal and avoid summarizing unless requested.
"
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt
                        ]
                    ],
                    'temperature' => 0.0, // Absolute minimum for maximum determinism
                ]);
            if ($response->failed()) {
                throw new Exception("LLM API call failed: " . $response->body());
            }

            $content = $response->json('choices.0.message.content');
            
            // Attempt to clean markdown if the LLM ignored instructions
            $cleanContent = $this->cleanJsonResponse($content);
            Log::info("LLM Clean Content: " . $cleanContent);
            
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
    protected function buildPrompt(string $chunk, string $schema, array $rules = []): string
    {
        $prompt = "### JSON SCHEMA\n{$schema}\n\n";
        
        if (!empty($rules)) {
            $prompt .= "### EXTRACTION GUIDELINES\n";
            foreach ($rules as $index => $rule) {
                $prompt .= ($index + 1) . ". {$rule}\n";
            }
            $prompt .= "\n";
        }
        
        $prompt .= "### INPUT TEXT\n{$chunk}\n\n";
        $prompt .= "Return the extracted data as a single JSON object matching the schema and guidelines above.";

        return $prompt;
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
