<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use Illuminate\Support\Facades\Log;

class DocumentParserService
{
    /**
     * Extract text from a file based on its mime type.
     */
    public function extractText(string $path): string
    {
        $fullPath = Storage::path($path);
        
        if (!file_exists($fullPath)) {
            throw new Exception("File not found at path: {$fullPath}");
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeType = mime_content_type($fullPath);

        Log::info("Extracting text from: {$path} (Ext: {$extension}, Mime: {$mimeType})");

        return match (true) {
            $extension === 'pdf' => $this->parsePdf($fullPath),
            in_array($extension, ['doc', 'docx']) => $this->parseWord($fullPath),
            in_array($extension, ['xlsx', 'xls', 'csv']) => $this->parseSpreadsheet($fullPath),
            in_array($extension, ['png', 'jpg', 'jpeg', 'bmp', 'tiff']) => $this->parseImage($fullPath),
            $extension === 'txt' || str_contains($mimeType, 'text/plain') => file_get_contents($fullPath),
            default => throw new Exception("Unsupported file type: {$extension} ({$mimeType})"),
        };
    }

    /**
     * Parse PDF files.
     */
    protected function parsePdf(string $path): string
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($path);
            $text = $pdf->getText();

            // Fallback to OCR if PDF has no text (likely scanned)
            if (empty(trim($text))) {
                Log::info("PDF has no text layer, falling back to OCR");
                return $this->parseImage($path);
            }

            return $this->normalizeText($text);
        } catch (Exception $e) {
            Log::warning("PdfParser failed, attempting OCR fallback: " . $e->getMessage());
            return $this->parseImage($path);
        }
    }

    /**
     * Parse Word documents.
     */
    protected function parseWord(string $path): string
    {
        $phpWord = WordIOFactory::load($path);
        $text = '';
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                }
            }
        }
        return $this->normalizeText($text);
    }

    /**
     * Parse Excel/CSV spreadsheets.
     */
    protected function parseSpreadsheet(string $path): string
    {
        $spreadsheet = SpreadsheetIOFactory::load($path);
        $worksheet = $spreadsheet->getActiveSheet();
        $text = '';
        foreach ($worksheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) {
                $rowData[] = $cell->getValue();
            }
            $text .= implode(" ", $rowData) . "\n";
        }
        return $this->normalizeText($text);
    }

    /**
     * Parse images or scanned files using OCR.
     */
    protected function parseImage(string $path): string
    {
        $tesseractBin = env('TESSERACT_BIN_PATH', 'tesseract');
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        $workingFile = $path;
        $tempFiles = [];

        // If it's a PDF, we must convert it to an image first because Tesseract on Windows often lacks PDF support
        if ($extension === 'pdf') {
            Log::info("Converting PDF to high-res TIFF for OCR...");
            $workingFile = $this->convertPdfToImage($path);
            $tempFiles[] = $workingFile;
        }

        $outputBase = tempnam(sys_get_temp_dir(), 'ocr_');
        $tempFiles[] = $outputBase;

        Log::info("Running OCR using binary: {$tesseractBin}");

        try {
            // Tesseract command: [bin] [input] [output_base] txt
            $command = sprintf('"%s" "%s" "%s" txt', $tesseractBin, $workingFile, $outputBase);
            $output = [];
            $returnVar = 0;
            
            exec($command, $output, $returnVar);

            if ($returnVar !== 0) {
                throw new Exception("Tesseract exited with code {$returnVar}. Command: {$command}");
            }

            $txtFile = $outputBase . '.txt';
            $tempFiles[] = $txtFile;

            if (!file_exists($txtFile)) {
                throw new Exception("OCR output file not found: {$txtFile}");
            }

            $text = file_get_contents($txtFile);
            
            $this->cleanupFiles($tempFiles);

            return $this->normalizeText($text);
        } catch (Exception $e) {
            $this->cleanupFiles($tempFiles);
            Log::error("OCR failed: " . $e->getMessage());
            throw new Exception("OCR failed. Check logs for details: " . $e->getMessage());
        }
    }

    /**
     * Convert PDF to a multi-page TIFF using Ghostscript.
     */
    protected function convertPdfToImage(string $pdfPath): string
    {
        $gsBin = env('GHOSTSCRIPT_BIN_PATH', 'gswin64c');
        $outputPath = tempnam(sys_get_temp_dir(), 'gs_') . '.tiff';

        // Ghostscript command to rasterize PDF to 300dpi TIFF
        // -dNOPAUSE -dBATCH -sDEVICE=tiff24nc -r300 -sOutputFile=... ...
        $command = sprintf(
            '"%s" -dNOPAUSE -dBATCH -sDEVICE=tiff24nc -r300 -sOutputFile="%s" "%s"',
            $gsBin,
            $outputPath,
            $pdfPath
        );

        Log::info("Running Ghostscript: {$command}");

        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            @unlink($outputPath);
            throw new Exception("Ghostscript failed with code {$returnVar}. Ensure Ghostscript is installed and path is correct in .env.");
        }

        if (!file_exists($outputPath) || filesize($outputPath) === 0) {
            @unlink($outputPath);
            throw new Exception("Ghostscript failed to generate output image.");
        }

        return $outputPath;
    }

    /**
     * Clean up temporary files.
     */
    protected function cleanupFiles(array $files): void
    {
        foreach ($files as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Clean up and normalize extracted text.
     */
    protected function normalizeText(string $text): string
    {
        // Ensure UTF-8 and remove invalid sequences
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        
        // Remove extra whitespace and line breaks
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
