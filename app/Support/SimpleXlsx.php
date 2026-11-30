<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use ZipArchive;

class SimpleXlsx
{
    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public static function binary(array $rows): string
    {
        $shared = [];
        $indexes = [];

        foreach ($rows as $row) {
            foreach ($row as $value) {
                $text = self::cellText($value);

                if (! array_key_exists($text, $indexes)) {
                    $indexes[$text] = count($shared);
                    $shared[] = $text;
                }
            }
        }

        $sheetRows = '';

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $cells = '';

            foreach ($row as $columnIndex => $value) {
                $text = self::cellText($value);
                $reference = self::columnLetter($columnIndex).$rowNumber;
                $cells .= '<c r="'.$reference.'" t="s"><v>'.$indexes[$text].'</v></c>';
            }

            $sheetRows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
        }

        $sharedXml = '';

        foreach ($shared as $text) {
            $sharedXml .= '<si><t xml:space="preserve">'.self::escape($text).'</t></si>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="المنتجات" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
                .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
                .'<borders count="1"><border/></borders>'
                .'<cellStyleXfs count="1"><xf/></cellStyleXfs>'
                .'<cellXfs count="1"><xf/></cellXfs>'
                .'</styleSheet>',
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($shared).'" uniqueCount="'.count($shared).'">'
                .$sharedXml
                .'</sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetViews><sheetView rightToLeft="1" workbookViewId="0"/></sheetViews>'
                .'<sheetData>'.$sheetRows.'</sheetData>'
                .'</worksheet>',
        ];

        $temporary = tempnam(sys_get_temp_dir(), 'xlsx');

        if ($temporary === false) {
            throw new InvalidArgumentException('تعذر إنشاء ملف الإكسل.');
        }

        $zip = new ZipArchive;

        if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new InvalidArgumentException('تعذر إنشاء ملف الإكسل.');
        }

        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        $binary = file_get_contents($temporary);
        unlink($temporary);

        if ($binary === false) {
            throw new InvalidArgumentException('تعذر قراءة ملف الإكسل.');
        }

        return $binary;
    }

    /**
     * @return list<list<string>>
     */
    public static function read(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('الملف مش شيت إكسل صالح.');
        }

        $sheetName = self::firstSheetName($zip);
        $sheetXml = $zip->getFromName($sheetName);
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        if (! is_string($sheetXml) || $sheetXml === '') {
            throw new InvalidArgumentException('الملف مش شيت إكسل صالح.');
        }

        $shared = is_string($sharedXml) ? self::sharedStrings($sharedXml) : [];
        $cells = self::sheetCells($sheetXml, $shared);

        if ($cells === []) {
            return [];
        }

        $maxRow = max(array_keys($cells));
        $rows = [];

        for ($rowNumber = 1; $rowNumber <= $maxRow; $rowNumber++) {
            $columns = $cells[$rowNumber] ?? [];
            $maxColumn = $columns === [] ? -1 : max(array_keys($columns));
            $row = [];

            for ($column = 0; $column <= $maxColumn; $column++) {
                $row[] = $columns[$column] ?? '';
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    public static function readCsv(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new InvalidArgumentException('تعذر قراءة الملف.');
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $delimiter = substr_count($contents, ';') > substr_count($contents, ',') ? ';' : ',';
        $handle = fopen('php://temp', 'rb+');

        if ($handle === false) {
            throw new InvalidArgumentException('تعذر قراءة الملف.');
        }

        fwrite($handle, $contents);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = array_map(fn (mixed $value): string => trim((string) $value), $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(string $xml): array
    {
        $document = self::document($xml);
        $strings = [];

        foreach ($document->getElementsByTagName('si') as $item) {
            $text = '';

            foreach ($item->getElementsByTagName('t') as $node) {
                $text .= $node->textContent;
            }

            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @param  list<string>  $shared
     * @return array<int, array<int, string>>
     */
    private static function sheetCells(string $xml, array $shared): array
    {
        $document = self::document($xml);
        $cells = [];

        foreach ($document->getElementsByTagName('c') as $cell) {
            if (! $cell instanceof DOMElement) {
                continue;
            }

            $reference = $cell->getAttribute('r');

            if (! preg_match('/^([A-Z]+)(\d+)$/', $reference, $matches)) {
                continue;
            }

            $column = self::columnIndex($matches[1]);
            $row = (int) $matches[2];
            $type = $cell->getAttribute('t');
            $value = '';

            if ($type === 'inlineStr') {
                foreach ($cell->getElementsByTagName('t') as $node) {
                    $value .= $node->textContent;
                }
            } else {
                $nodes = $cell->getElementsByTagName('v');
                $raw = $nodes->length > 0 ? $nodes->item(0)?->textContent ?? '' : '';
                $value = $type === 's' ? ($shared[(int) $raw] ?? '') : $raw;
            }

            $cells[$row][$column] = trim($value);
        }

        return $cells;
    }

    private static function firstSheetName(ZipArchive $zip): string
    {
        $relations = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $workbook = $zip->getFromName('xl/workbook.xml');

        if (! is_string($relations) || ! is_string($workbook)) {
            return 'xl/worksheets/sheet1.xml';
        }

        $workbookDocument = self::document($workbook);
        $firstSheet = $workbookDocument->getElementsByTagName('sheet')->item(0);

        if (! $firstSheet instanceof DOMElement) {
            return 'xl/worksheets/sheet1.xml';
        }

        $relationId = $firstSheet->getAttribute('r:id');

        if ($relationId === '') {
            $relationId = $firstSheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
        }

        $relationsDocument = self::document($relations);

        foreach ($relationsDocument->getElementsByTagName('Relationship') as $relation) {
            if (! $relation instanceof DOMElement || $relation->getAttribute('Id') !== $relationId) {
                continue;
            }

            $target = $relation->getAttribute('Target');
            $target = ltrim($target, '/');

            if (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.$target;
            }

            return $target;
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function document(string $xml): DOMDocument
    {
        $document = new DOMDocument;
        $loaded = $document->loadXML($xml, LIBXML_NONET);

        if ($loaded === false) {
            throw new InvalidArgumentException('الملف مش شيت إكسل صالح.');
        }

        return $document;
    }

    private static function cellText(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private static function columnIndex(string $letters): int
    {
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }
}
