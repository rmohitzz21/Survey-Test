<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use XMLReader;
use ZipArchive;

/** Read email columns only. No cell formulas, macros or external resources. */
final class LeadSpreadsheet
{
    public static function read(array $files): array
    {
        $paths = $files['tmp_name'] ?? [];
        if (!is_array($paths) || !$paths || count($paths) > 5) {
            throw new InvalidArgumentException('Choose 1–5 Excel or CSV files.');
        }
        $values = [];
        $size = 0;
        foreach ($paths as $i => $path) {
            if (($files['error'][$i] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($path)) {
                throw new InvalidArgumentException('Upload failed. Check your file size and try again.');
            }
            $size += filesize($path);
            if ($size > 5 * 1024 * 1024) {
                throw new InvalidArgumentException('Upload up to 5 MB in total.');
            }
            $extension = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
            self::append($path, $extension, $values);
        }
        return $values;
    }

    public static function append(string $path, string $extension, array &$values): void
    {
        $rows = match ($extension) {
            'csv' => self::csv($path),
            'xlsx' => self::xlsx($path),
            default => throw new InvalidArgumentException('Save the spreadsheet as .xlsx or .csv.'),
        };
        $columns = null;
        $start = count($values);
        foreach ($rows as $row) {
            if (!$row) continue;
            if ($columns === null) {
                $columns = [];
                foreach ($row as $key => $text) {
                    $label = preg_replace('/[^a-z0-9]/', '', strtolower($text));
                    if (preg_match('/^(primary|secondary|business|work|contact|company|personal)?email(address|id)?[0-9]*(value)?$/', $label)) {
                        $columns[] = $key;
                    }
                }
                if ($columns) continue;
                if (count($row) !== 1 || !str_contains(reset($row), '@')) {
                    throw new InvalidArgumentException('Use an Email column in the first row of each file.');
                }
                $columns = array_keys($row);
            }
            foreach ($columns as $key) {
                $text = trim($row[$key] ?? '');
                if ($text === '') continue;
                foreach (preg_split('/\s*(?:[,;]|:::|[\r\n]+)\s*/', $text, 10001, PREG_SPLIT_NO_EMPTY) as $email) {
                    $values[] = strtolower(trim($email));
                    if (count($values) > 10000) throw new InvalidArgumentException('Import up to 10,000 addresses at once.');
                }
            }
        }
        if (count($values) === $start) throw new InvalidArgumentException('No email addresses found in the first sheet.');
    }

    private static function csv(string $path): iterable
    {
        $fp = fopen($path, 'rb');
        try {
            $first = (string)fgets($fp);
            $separator = ',';
            foreach (["\t", ';'] as $candidate) {
                if (substr_count($first, $candidate) > substr_count($first, $separator)) $separator = $candidate;
            }
            rewind($fp);
            while (($row = fgetcsv($fp, 0, $separator, '"', '')) !== false) {
                yield array_filter(array_map('trim', $row), 'strlen');
            }
        } finally {
            fclose($fp);
        }
    }

    private static function xml(ZipArchive $zip, string $part): XMLReader
    {
        $stat = $zip->statName($part);
        if (!$stat || $stat['size'] > 12582912) throw new InvalidArgumentException('Missing or oversized Excel sheet. Export it as CSV.');
        $xml = $zip->getFromName($part, 12582913);
        $reader = new XMLReader();
        if (!$xml || str_contains($xml, "\0") || stripos($xml, '<!DOCTYPE') !== false ||
            !$reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new InvalidArgumentException('Invalid Excel file.');
        }
        return $reader;
    }

    private static function xlsx(string $path): iterable
    {
        if (!class_exists(ZipArchive::class) || !class_exists(XMLReader::class)) {
            throw new InvalidArgumentException('Excel support is unavailable on this server. Export the sheet as CSV.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new InvalidArgumentException('Invalid or password-protected workbook.');
        try {
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $xml = self::xml($zip, 'xl/sharedStrings.xml');
                while ($xml->read()) {
                    if ($xml->nodeType === XMLReader::ELEMENT && $xml->localName === 'si') {
                        if (count($strings) >= 150000) throw new InvalidArgumentException('Workbook too large. Export as CSV.');
                        $strings[] = $xml->readString();
                    }
                }
                $xml->close();
            }
            $book = self::xml($zip, 'xl/workbook.xml');
            $id = null;
            while ($book->read()) {
                if ($book->nodeType === XMLReader::ELEMENT && $book->localName === 'sheet') {
                    $id = $book->getAttributeNs('id', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    break;
                }
            }
            $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
            $part = '';
            while ($rels->read()) {
                if ($id && $rels->nodeType === XMLReader::ELEMENT && $rels->getAttribute('Id') === $id) {
                    $part = (string)$rels->getAttribute('Target');
                    break;
                }
            }
            if (!preg_match('~^(?:/xl/)?worksheets/[^/]+\.xml$~D', $part)) throw new InvalidArgumentException('Cannot read the first sheet. Export as CSV.');
            $xml = self::xml($zip, str_starts_with($part, '/') ? substr($part, 1) : 'xl/' . $part);
            $row = [];
            $complete = false;
            while ($xml->read()) {
                if ($xml->nodeType === XMLReader::ELEMENT && $xml->localName === 'c') {
                    $col = rtrim((string)$xml->getAttribute('r'), '0123456789');
                    $type = $xml->getAttribute('t');
                    if ($xml->isEmptyElement) continue;
                    $value = '';
                    $formula = false;
                    while ($xml->read() && !($xml->nodeType === XMLReader::END_ELEMENT && $xml->localName === 'c')) {
                        if ($xml->nodeType !== XMLReader::ELEMENT) continue;
                        if ($xml->localName === 'f') $formula = true;
                        if (in_array($xml->localName, ['v','t'], true)) $value .= $xml->readString();
                    }
                    if ($type === 's') $value = $strings[(int)$value] ?? '';
                    if (!$formula && trim($value) !== '') $row[$col] = trim($value);
                } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $xml->localName === 'row') {
                    yield $row;
                    $row = [];
                } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $xml->localName === 'worksheet') {
                    $complete = true;
                }
            }
            if (!$complete) throw new InvalidArgumentException('Incomplete Excel worksheet.');
        } finally {
            $zip->close();
        }
    }
}
