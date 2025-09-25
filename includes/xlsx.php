<?php
// Generador XLSX mínimo (una hoja) sin librerías externas
class SimpleXLSXBuilder {
    private $rows = [];
    private $sheetName = 'Resultados';

    public function addRow(array $cells){ $this->rows[] = $cells; }
    public function setSheetName($name){ if ($name) $this->sheetName = $name; }

    public function output($filename='resultados.xlsx'){
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            echo 'La extensión ZIP no está habilitada.';
            return;
        }
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'xlsx_' . uniqid();
        @mkdir($base, 0777, true);
        @mkdir($base . '/_rels', 0777, true);
        @mkdir($base . '/docProps', 0777, true);
        @mkdir($base . '/xl/_rels', 0777, true);
        @mkdir($base . '/xl/worksheets', 0777, true);

        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
          . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
          . '<Default Extension="xml" ContentType="application/xml"/>'
          . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
          . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
          . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
          . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
          . '</Types>';
        file_put_contents($base . '/[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
          . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
          . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
          . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
          . '</Relationships>';
        file_put_contents($base . '/_rels/.rels', $rels);

        // docProps/core.xml
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $core = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
          . 'xmlns:dc="http://purl.org/dc/elements/1.1/" '
          . 'xmlns:dcterms="http://purl.org/dc/terms/" '
          . 'xmlns:dcmitype="http://purl.org/dc/dcmitype/" '
          . 'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
          . '<dc:title>Resultados</dc:title>'
          . '<dc:creator>Map Extractor</dc:creator>'
          . '<cp:lastModifiedBy>Map Extractor</cp:lastModifiedBy>'
          . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>'
          . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>'
          . '</cp:coreProperties>';
        file_put_contents($base . '/docProps/core.xml', $core);

        // docProps/app.xml
        $app = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" '
          . 'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
          . '<Application>Map Extractor</Application>'
          . '</Properties>';
        file_put_contents($base . '/docProps/app.xml', $app);

        // xl/workbook.xml
        $sheetNameEsc = htmlspecialchars($this->sheetName, ENT_QUOTES);
        $workbook = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
          . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
          . '<sheets><sheet name="' . $sheetNameEsc . '" sheetId="1" r:id="rId1"/></sheets>'
          . '</workbook>';
        file_put_contents($base . '/xl/workbook.xml', $workbook);

        // xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
          . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
          . '</Relationships>';
        file_put_contents($base . '/xl/_rels/workbook.xml.rels', $wbRels);

        // xl/worksheets/sheet1.xml (celdas como inlineStr)
        $rowsXml = '';
        $rowNum = 1;
        foreach ($this->rows as $row) {
            $cellsXml = '';
            $colNum = 1;
            foreach ($row as $cell) {
                $cRef = $this->colName($colNum) . $rowNum;
                $cellVal = htmlspecialchars((string)$cell, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $cellsXml .= '<c r="' . $cRef . '" t="inlineStr"><is><t>' . $cellVal . '</t></is></c>';
                $colNum++;
            }
            $rowsXml .= '<row r="' . $rowNum . '">' . $cellsXml . '</row>';
            $rowNum++;
        }
        $sheet = '<?xml version="1.0" encoding="UTF-8"?>'
          . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
          . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
          . '<sheetData>' . $rowsXml . '</sheetData>'
          . '</worksheet>';
        file_put_contents($base . '/xl/worksheets/sheet1.xml', $sheet);

        // Zip
        $zipPath = $base . '/out.xlsx';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            http_response_code(500); echo 'No se pudo crear XLSX'; return;
        }
        $files = [
            '[Content_Types].xml',
            '_rels/.rels',
            'docProps/app.xml',
            'docProps/core.xml',
            'xl/_rels/workbook.xml.rels',
            'xl/workbook.xml',
            'xl/worksheets/sheet1.xml'
        ];
        foreach ($files as $rel) { $zip->addFile($base . '/' . $rel, $rel); }
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        readfile($zipPath);

        // Cleanup
        @unlink($zipPath);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach($it as $file){
            if ($file->isDir()) @rmdir($file->getRealPath()); else @unlink($file->getRealPath());
        }
        @rmdir($base);
    }

    private function colName($index){
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }
        return $name;
    }
}
