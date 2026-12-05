<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use PharData;

final class OrganizationDocumentText
{
    private const MAX_DOCUMENT_BYTES = 10 * 1024 * 1024;
    private const MAX_XML_BYTES = 4 * 1024 * 1024;
    private const WORD_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public static function fromDocx(string $path): ?string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'iserve-document-');
        if ($temporary === false) {
            return null;
        }
        $zipPath = $temporary.'.zip';

        $input = null;
        $output = null;
        try {
            $input = Storage::readStream($path);
            $output = fopen($zipPath, 'wb');
            if (!is_resource($input) || !is_resource($output)) {
                return null;
            }
            $length = stream_copy_to_stream($input, $output, self::MAX_DOCUMENT_BYTES + 1);
            fclose($output);
            if (!$length || $length > self::MAX_DOCUMENT_BYTES) {
                return null;
            }
            $archive = new PharData($zipPath);
            if (!isset($archive['word/document.xml'])) {
                return null;
            }
            $document = $archive['word/document.xml'];
            if ($document->getSize() > self::MAX_XML_BYTES) {
                return null;
            }
            return self::paragraphs($document->getContent());
        } catch (\Exception) {
            return null;
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            unset($document, $archive);
            if (is_file($zipPath)) {
                unlink($zipPath);
            }
            unlink($temporary);
        }
    }

    private static function paragraphs(string $xml): ?string
    {
        if (stripos($xml, '<!DOCTYPE') !== false) {
            return null;
        }
        $document = new DOMDocument();
        if (!$document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $document->doctype) {
            return null;
        }
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::WORD_NAMESPACE);
        $paragraphs = [];
        foreach ($xpath->query('//w:body//w:p') as $paragraph) {
            $text = '';
            foreach ($xpath->query('./w:r/w:t | ./w:r/w:tab | ./w:r/w:br | ./w:r/w:cr | ./w:hyperlink/w:r/w:t', $paragraph) as $piece) {
                $text .= match ($piece->localName) {
                    'tab' => "\t",
                    'br', 'cr' => "\n",
                    default => $piece->textContent,
                };
            }
            $paragraphs[] = $text;
        }

        $text = trim(implode("\n", $paragraphs));
        return $text !== '' ? $text : null;
    }
}
