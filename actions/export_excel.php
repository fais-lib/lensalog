<?php
require_once __DIR__ . '/../config/auth_check.php';
/** @var mysqli $conn */

$query = mysqli_query($conn, "SELECT * FROM riwayat_peminjaman ORDER BY id DESC");

$rows = [];
$headers = ['No', 'Kode Aset', 'Nama Peralatan', 'Peminjam / PIC', 'Waktu Keluar', 'Waktu Kembali', 'Status Log'];
$col_widths = [6, 14, 24, 20, 22, 22, 16];

$no = 1;
while ($r = mysqli_fetch_assoc($query)) {
    $waktu_keluar  = date('d M Y, H:i', strtotime($r['waktu_pinjam']));
    $waktu_kembali = $r['waktu_kembali'] ? date('d M Y, H:i', strtotime($r['waktu_kembali'])) : 'Masih di luar';

    $row_data = [
        (string)$no++,
        $r['kode_aset'],
        $r['nama_gear'],
        $r['peminjam'],
        $waktu_keluar,
        $waktu_kembali,
        $r['keterangan']
    ];
    $rows[] = $row_data;

    foreach ($row_data as $idx => $val) {
        $len = mb_strlen($val) + 4;
        if ($len > $col_widths[$idx]) {
            $col_widths[$idx] = $len;
        }
    }
}

if (empty($rows)) {
    $rows[] = ['-', '-', 'Belum ada riwayat sirkulasi tercatat', '-', '-', '-', '-'];
}

function colLetter($index) {
    return chr(65 + $index);
}

// Susun namespace resmi OpenXML agar tidak terpotong saat copy-paste
$base = 'http://' . 'schemas.openxmlformats.org';
$nsTypes    = $base . '/package/2006/content-types';
$nsRels     = $base . '/package/2006/relationships';
$nsOffice   = $base . '/officeDocument/2006/relationships';
$nsMain     = $base . '/spreadsheetml/2006/main';

// 1. [Content_Types].xml
$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="' . $nsTypes . '">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

// 2. _rels/.rels
$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="' . $nsRels . '">
    <Relationship Id="rId1" Type="' . $nsOffice . '/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

// 3. xl/workbook.xml
$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="' . $nsMain . '" xmlns:r="' . $nsOffice . '">
    <sheets>
        <sheet name="Riwayat Sirkulasi" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>';

// 4. xl/_rels/workbook.xml.rels
$workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="' . $nsRels . '">
    <Relationship Id="rId1" Type="' . $nsOffice . '/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="' . $nsOffice . '/styles" Target="styles.xml"/>
</Relationships>';

// 5. xl/styles.xml (Header Slate Gelap + Garis Border Hitam Tipis di Semua Sel)
$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="' . $nsMain . '">
    <fonts count="4">
        <font><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="14"/><name val="Calibri"/></font>
        <font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FF000000"/></left>
            <right style="thin"><color rgb="FF000000"/></right>
            <top style="thin"><color rgb="FF000000"/></top>
            <bottom style="thin"><color rgb="FF000000"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="6">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
            <alignment horizontal="left" vertical="center"/>
        </xf>
    </cellXfs>
</styleSheet>';

// 6. xl/worksheets/sheet1.xml
$colsXml = '<cols>';
foreach ($col_widths as $idx => $w) {
    $colNum = $idx + 1;
    $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
}
$colsXml .= '</cols>';

$titleText    = htmlspecialchars('LAPORAN RIWAYAT SIRKULASI GEAR - LENSALOG STUDIO', ENT_XML1);
$subtitleText = htmlspecialchars('Dicetak oleh: ' . $_SESSION['nama'] . ' (' . $_SESSION['role'] . ') | Tanggal: ' . date('d M Y, H:i') . ' WIB', ENT_XML1);

$sheetData = '<sheetData>';
$sheetData .= '<row r="1" ht="24" customHeight="1"><c r="A1" t="inlineStr" s="1"><is><t>' . $titleText . '</t></is></c></row>';
$sheetData .= '<row r="2" ht="18" customHeight="1"><c r="A2" t="inlineStr" s="2"><is><t>' . $subtitleText . '</t></is></c></row>';

$sheetData .= '<row r="4" ht="24" customHeight="1">';
foreach ($headers as $idx => $hText) {
    $cellRef = colLetter($idx) . '4';
    $sheetData .= '<c r="' . $cellRef . '" t="inlineStr" s="3"><is><t>' . htmlspecialchars($hText, ENT_XML1) . '</t></is></c>';
}
$sheetData .= '</row>';

$currentRow = 5;
foreach ($rows as $row_data) {
    $sheetData .= '<row r="' . $currentRow . '" ht="20" customHeight="1">';
    foreach ($row_data as $idx => $val) {
        $cellRef = colLetter($idx) . $currentRow;
        $styleIdx = ($idx === 2 || $idx === 3) ? 5 : 4;
        $sheetData .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $styleIdx . '"><is><t>' . htmlspecialchars($val, ENT_XML1) . '</t></is></c>';
    }
    $sheetData .= '</row>';
    $currentRow++;
}
$sheetData .= '</sheetData>';

$worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="' . $nsMain . '">
    ' . $colsXml . '
    ' . $sheetData . '
</worksheet>';

// Buat arsip .xlsx
$tmpFile = tempnam(sys_get_temp_dir(), 'xlsx');
$zip = new ZipArchive();
if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    $zip->close();
}

if (ob_get_length()) {
    ob_end_clean();
}

$filename = "Laporan_Sirkulasi_LensaLog_" . date('Ymd_His') . ".xlsx";
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Content-Length: " . filesize($tmpFile));
header("Cache-Control: max-age=0");

readfile($tmpFile);
unlink($tmpFile);
exit;
