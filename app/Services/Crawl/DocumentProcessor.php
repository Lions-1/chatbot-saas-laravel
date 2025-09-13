<?php

namespace App\Services\Crawl;

use App\Models\KbDocument;
use App\Models\KbChunk;
use Smalot\PdfParser\Parser as PdfParser;
use Illuminate\Support\Facades\DB;

class DocumentProcessor
{
    /**
     * Process uploaded document and extract content
     */
    public function processUploadedDocument(KbDocument $document): bool
    {
        try {
            $filePath = storage_path('app/' . $document->url_or_path);
            
            if (!file_exists($filePath)) {
                $document->update([
                    'status' => 'failed',
                    'error_message' => 'File not found: ' . $filePath
                ]);
                return false;
            }

            $mimeType = mime_content_type($filePath);
            $content = '';

            switch ($mimeType) {
                case 'application/pdf':
                    $content = $this->extractPdfContent($filePath);
                    break;
                case 'text/plain':
                    $content = $this->extractTextContent($filePath);
                    break;
                case 'text/markdown':
                    $content = $this->extractMarkdownContent($filePath);
                    break;
                case 'text/csv':
                case 'application/csv':
                    $content = $this->extractCsvContent($filePath);
                    break;
                default:
                    // Try to read as plain text
                    $content = $this->extractTextContent($filePath);
            }

            if (empty($content)) {
                $document->update([
                    'status' => 'failed',
                    'error_message' => 'Could not extract content from file'
                ]);
                return false;
            }

            // Update document with extracted content
            $document->update([
                'status' => 'processing',
                'lang' => $this->detectLanguage($content),
                'hash' => md5($content),
            ]);

            // Process content into chunks
            $this->processContentIntoChunks($document, $content);

            // Mark as processed
            $document->update(['status' => 'processed']);

            return true;

        } catch (\Exception $e) {
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Extract content from PDF files
     */
    private function extractPdfContent(string $filePath): string
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();
            
            return $this->cleanText($text);
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Extract content from plain text files
     */
    private function extractTextContent(string $filePath): string
    {
        try {
            $content = file_get_contents($filePath);
            return $this->cleanText($content);
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Extract content from Markdown files
     */
    private function extractMarkdownContent(string $filePath): string
    {
        try {
            $content = file_get_contents($filePath);
            
            // Remove Markdown syntax for better searchability
            $content = preg_replace('/^#+\s+/m', '', $content); // Headers
            $content = preg_replace('/\*\*(.*?)\*\*/', '$1', $content); // Bold
            $content = preg_replace('/\*(.*?)\*/', '$1', $content); // Italic
            $content = preg_replace('/\[(.*?)\]\(.*?\)/', '$1', $content); // Links
            $content = preg_replace('/`(.*?)`/', '$1', $content); // Inline code
            $content = preg_replace('/```[\s\S]*?```/', '', $content); // Code blocks
            
            return $this->cleanText($content);
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Extract content from CSV files
     */
    private function extractCsvContent(string $filePath): string
    {
        try {
            $handle = fopen($filePath, 'r');
            if (!$handle) {
                return '';
            }

            $content = [];
            $header = fgetcsv($handle); // Get header row
            
            if ($header) {
                $content[] = implode(' ', $header);
            }

            // Read data rows and convert to text
            while (($row = fgetcsv($handle)) !== false) {
                if (!empty(array_filter($row))) { // Skip empty rows
                    $content[] = implode(' ', array_filter($row));
                }
            }

            fclose($handle);
            
            return $this->cleanText(implode("\n", $content));
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Clean and normalize extracted text
     */
    private function cleanText(string $text): string
    {
        // Remove extra whitespace and normalize
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Remove unwanted characters but keep basic punctuation
        $text = preg_replace('/[^\p{L}\p{N}\p{P}\p{S}\s]/u', '', $text);
        
        return $text;
    }

    /**
     * Process content into manageable chunks
     */
    private function processContentIntoChunks(KbDocument $document, string $content): void
    {
        // Delete existing chunks for this document
        KbChunk::where('doc_id', $document->id)->delete();
        
        // Split content into chunks (approximately 500 words each)
        $sentences = preg_split('/(?<=[.!?])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        $chunks = [];
        $currentChunk = '';
        $wordCount = 0;
        $maxWords = 500;
        $ordinal = 1;
        
        foreach ($sentences as $sentence) {
            $sentenceWords = str_word_count($sentence);
            
            if ($wordCount + $sentenceWords > $maxWords && !empty($currentChunk)) {
                // Save current chunk
                $chunks[] = [
                    'doc_id' => $document->id,
                    'ordinal' => $ordinal++,
                    'text_md' => trim($currentChunk),
                    'tokens' => $wordCount,
                    'lang' => $document->lang,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                $currentChunk = $sentence;
                $wordCount = $sentenceWords;
            } else {
                $currentChunk .= ' ' . $sentence;
                $wordCount += $sentenceWords;
            }
        }
        
        // Save final chunk
        if (!empty($currentChunk)) {
            $chunks[] = [
                'doc_id' => $document->id,
                'ordinal' => $ordinal,
                'text_md' => trim($currentChunk),
                'tokens' => $wordCount,
                'lang' => $document->lang,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        // Batch insert chunks
        if (!empty($chunks)) {
            KbChunk::insert($chunks);
        }
    }

    /**
     * Simple language detection based on common words
     */
    private function detectLanguage(string $text): string
    {
        $sample = substr(strtolower($text), 0, 1000);
        
        // Language indicators (basic detection)
        $languageIndicators = [
            'en' => ['the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'had', 'was', 'one', 'our'],
            'es' => ['que', 'los', 'del', 'las', 'una', 'con', 'por', 'para', 'como', 'más', 'pero', 'sus'],
            'fr' => ['que', 'les', 'des', 'une', 'sur', 'avec', 'ses', 'pour', 'son', 'une', 'par', 'tout'],
        ];
        
        $scores = [];
        
        foreach ($languageIndicators as $lang => $words) {
            $score = 0;
            foreach ($words as $word) {
                $score += substr_count($sample, ' ' . $word . ' ');
            }
            $scores[$lang] = $score;
        }
        
        // Return language with highest score, default to English
        arsort($scores);
        $detectedLang = array_key_first($scores);
        
        return $scores[$detectedLang] > 0 ? $detectedLang : 'en';
    }
}