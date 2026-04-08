<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Extraction;
use Exception;
use Illuminate\Support\Facades\Log;

class DataExtractionService
{
    protected DocumentParserService $parser;
    protected TextChunkingService $chunker;
    protected LLMService $llm;

    public function __construct(
        DocumentParserService $parser,
        TextChunkingService $chunker,
        LLMService $llm
    ) {
        $this->parser = $parser;
        $this->chunker = $chunker;
        $this->llm = $llm;
    }

    /**
     * Coordinate the full extraction process.
     */
    public function process(Document $document): void
    {
        try {
            $document->update(['status' => 'processing', 'progress' => 5]);

            // 1. Extract raw text
            $text = $this->parser->extractText($document->file_path);
            $document->update(['progress' => 15]);

            // 2. Chunk text
            $chunks = $this->chunker->chunkText($text);
            $document->update(['progress' => 20]);

            // 3. Define the schema
            $schema = $this->getSchema();

            // 4. Send each chunk to LLM and collect results
            $allResults = [];
            $totalChunks = count($chunks);
            
            foreach ($chunks as $index => $chunk) {
                $retryCount = 0;
                $success = false;
                
                while (!$success && $retryCount < 2) {
                    try {
                        $result = $this->llm->extractData($chunk, $schema);
                        $allResults[] = $result;
                        $success = true;
                    } catch (Exception $e) {
                        $retryCount++;
                        if ($retryCount >= 2) {
                            Log::error("Chunk processing failed after {$retryCount} retries: " . $e->getMessage());
                        }
                    }
                }

                // Update progress based on chunks processed (from 20% to 90%)
                $currentProgress = 20 + round((($index + 1) / $totalChunks) * 70);
                $document->update(['progress' => $currentProgress]);
            }

            // 5. Merge results
            $mergedJson = $this->mergeResults($allResults);
            $document->update(['progress' => 95]);

            // 6. Store extraction
            Extraction::create([
                'document_id' => $document->id,
                'extracted_json' => $mergedJson,
            ]);

            $document->update(['status' => 'completed']);

        } catch (Exception $e) {
            Log::error("Document processing failed: " . $e->getMessage());
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Define the target schema for extraction.
     */
    protected function getSchema(): string
    {
        return json_encode([
            "document_type" => "string",
            "entities" => [
                [
                    "name" => "string",
                    "type" => "string",
                    "attributes" => (object)[]
                ]
            ],
            "sections" => [
                [
                    "title" => "string",
                    "content_summary" => "string",
                    "key_points" => [ "string" ]
                ]
            ]
        ], JSON_PRETTY_PRINT);
    }

    /**
     * Merge multiple extraction results into a single cohesive structure.
     */
    protected function mergeResults(array $results): array
    {
        if (empty($results)) return [];

        $final = [
            'document_type' => $results[0]['document_type'] ?? 'unknown',
            'entities' => [],
            'sections' => [],
        ];

        foreach ($results as $result) {
            // Merge entities (avoid duplicates by name/type)
            if (isset($result['entities'])) {
                foreach ($result['entities'] as $entity) {
                    $key = ($entity['name'] ?? '') . '|' . ($entity['type'] ?? '');
                    $final['entities'][$key] = $entity;
                }
            }

            // Merge sections
            if (isset($result['sections'])) {
                foreach ($result['sections'] as $section) {
                    $final['sections'][] = $section;
                }
            }
        }

        // Convert entities associative array back to indexed
        $final['entities'] = array_values($final['entities']);

        return $final;
    }
}
