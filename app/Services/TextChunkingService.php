<?php

namespace App\Services;

class TextChunkingService
{
    /**
     * Split text into chunks with overlap and paragraph awareness.
     *
     * @param string $text The text to chunk
     * @param int $chunkSize Target size of each chunk
     * @param int $overlap Size of overlap between chunks
     * @return array
     */
    public function chunkText(string $text, int $chunkSize = 1500, int $overlap = 200): array
    {
        if (strlen($text) <= $chunkSize) {
            return [$text];
        }

        $chunks = [];
        $start = 0;
        $totalLength = strlen($text);

        while ($start < $totalLength) {
            $end = $start + $chunkSize;

            if ($end >= $totalLength) {
                $chunks[] = substr($text, $start);
                break;
            }

            // Try to find a paragraph break (double newline or similar) near the target end
            $searchRange = 250; // Look 250 chars around the end point
            $lookAhead = substr($text, $end - $searchRange, $searchRange * 2);
            
            // Look for paragraph or sentence boundaries
            $boundary = $this->findBoundary($lookAhead, $searchRange);
            
            if ($boundary !== null) {
                // Adjust final split point based on found boundary
                $splitPoint = ($end - $searchRange) + $boundary;
                $chunks[] = substr($text, $start, $splitPoint - $start);
                $start = $splitPoint - $overlap;
            } else {
                // Hard split at chunk size if no boundary found
                $chunks[] = substr($text, $start, $chunkSize);
                $start = $end - $overlap;
            }

            // Ensure we don't get stuck in an infinite loop
            if ($start < 0) $start = 0;
            if ($start >= $totalLength - $overlap) break;
        }

        return $chunks;
    }

    /**
     * Find a logical boundary (paragraph, sentence, or word) in a string.
     */
    protected function findBoundary(string $text, int $centerOffset): ?int
    {
        // 1. Try Paragraph breaks (double newline or similar)
        $paragraphPos = strrpos(substr($text, 0, $centerOffset + 50), "\n\n");
        if ($paragraphPos !== false) return $paragraphPos + 2;

        // 2. Try Sentence breaks (. followed by space)
        $sentencePos = strrpos(substr($text, 0, $centerOffset + 20), ". ");
        if ($sentencePos !== false) return $sentencePos + 2;

        // 3. Try Word breaks (space)
        $wordPos = strrpos(substr($text, 0, $centerOffset + 10), " ");
        if ($wordPos !== false) return $wordPos + 1;

        return null; // Force hard split
    }
}
