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

            // 3. Get the defined schema and rules
            $schema = $document->extraction_schema ?? $this->getDefaultSchema();
            $rules = $document->extraction_rules ?? [];

            // 4. Send each chunk to LLM and collect results
            $allResults = [];
            $totalChunks = count($chunks);
            
            foreach ($chunks as $index => $chunk) {
                $retryCount = 0;
                $success = false;
                
                while (!$success && $retryCount < 2) {
                    try {
                        $result = $this->llm->extractData($chunk, $schema, $rules);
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
     * Get the default target schema for extraction if none provided.
     */
    protected function getDefaultSchema(): string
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
     * Merge multiple extraction results into a single cohesive structure generically.
     */
    protected function mergeResults(array $results): array
    {
        if (empty($results)) return [];

        $final = [];

        foreach ($results as $result) {
            if (!is_array($result)) continue;
            $final = $this->deepMerge($final, $result);
        }

        return $final;
    }

    /**
     * Recursively merge two arrays, concatenating lists and merging associative maps.
     */
    protected function deepMerge(array $target, array $source): array
    {
        foreach ($source as $key => $value) {
            if (is_array($value) && isset($target[$key]) && is_array($target[$key])) {
                if (array_is_list($value) && array_is_list($target[$key])) {
                    // Merge lists (append)
                    $target[$key] = array_merge($target[$key], $value);
                    
                    // Deduplicate if it's a simple list of strings/numbers
                    if ($this->isSimpleList($target[$key])) {
                        $target[$key] = array_values(array_unique($target[$key], SORT_REGULAR));
                    }
                } else {
                    // Merge associative arrays
                    $target[$key] = $this->deepMerge($target[$key], $value);
                }
            } else {
                // Overwrite if new value is not null, or target value is null
                if ($value !== null) {
                    $target[$key] = $value;
                }
            }
        }
        return $target;
    }

    /**
     * Check if a list contains only scalar values.
     */
    protected function isSimpleList(array $list): bool
    {
        foreach ($list as $item) {
            if (is_array($item) || is_object($item)) return false;
        }
        return true;
    }
}
