<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
$form_id = (int)($_GET['id'] ?? 0);
$form = q("SELECT * FROM forms WHERE id=?", [$form_id])->fetch();
if(!$form){ die('Form tidak ditemukan'); }
$fields = q("SELECT * FROM form_fields WHERE form_id=? ORDER BY position ASC", [$form_id])->fetchAll();
$responses = q("SELECT * FROM responses WHERE form_id=? ORDER BY submitted_at DESC", [$form_id])->fetchAll();

$headers = array_merge(['submitted_at'], array_map(fn($f)=>$f['label'], $fields), ['ip']);
$rows = [];
foreach($responses as $r){
  $ans = q("SELECT * FROM response_details WHERE response_id=?", [$r['id']])->fetchAll();
  $map = [];
  foreach($ans as $a){ $map[$a['field_id']] = $a['answer']; }
  $row = [$r['submitted_at']];
  foreach($fields as $fld){
    $row[] = $map[$fld['id']] ?? '';
  }
  $row[] = $r['user_ip'];
  $rows[] = $row;
}

// Minimal XLSX builder
$tmp = sys_get_temp_dir() . '/xlsx_' . bin2hex(random_bytes(4));
@mkdir($tmp, 0777, true);
@mkdir("$tmp/_rels", 0777, true);
@mkdir("$tmp/xl/_rels", 0777, true);
@mkdir("$tmp/xl/worksheets", 0777, true);

file_put_contents("$tmp/[Content_Types].xml", '<?xml version="1.0" encoding="UTF-8"?>'
.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
.'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
.'<Default Extension="xml" ContentType="application/xml"/>'
.'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
.'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
.'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
.'</Types>');

file_put_contents("$tmp/_rels/.rels", '<?xml version="1.0" encoding="UTF-8"?>'
.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
.'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
.'</Relationships>');

file_put_contents("$tmp/xl/_rels/workbook.xml.rels", '<?xml version="1.0" encoding="UTF-8"?>'
.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
.'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
.'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
.'</Relationships>');

file_put_contents("$tmp/xl/workbook.xml", '<?xml version="1.0" encoding="UTF-8"?>'
.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
.'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
.'<sheets><sheet name="Responses" sheetId="1" r:id="rId1"/></sheets></workbook>');

file_put_contents("$tmp/xl/styles.xml", '<?xml version="1.0" encoding="UTF-8"?>'
.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
.'<fonts count="1"><font><sz val="11"/><color theme="1"/><name val="Calibri"/></font></fonts>'
.'<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
.'<borders count="1"><border/></borders>'
.'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
.'<cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>'
.'</styleSheet>');

# Build sheet data (sharedStrings-less, inlineStr)
def esc(s):
    if s is None: return ''
    return (str(s)
            .replace('&','&amp;')
            .replace('<','&lt;')
            .replace('>','&gt;')
            .replace('"','&quot;'))

rows_xml = ""
# Header
h = ''.join([f'<c t="inlineStr"><is><t>{esc(col)}</t></is></c>' for col in $headers])
rows_xml += f'<row r="1">{h}</row>'

rindex = 2
for row in $rows:
    cells = ''.join([f'<c t="inlineStr"><is><t>{esc(val)}</t></is></c>' for val in row])
    rows_xml += f'<row r="{rindex}">{cells}</row>'
    rindex += 1

sheet = '<?xml version="1.0" encoding="UTF-8"?>' + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' + f'<sheetData>{rows_xml}</sheetData></worksheet>'

file_put_contents("$tmp/xl/worksheets/sheet1.xml", $sheet);

$zipname = 'export_' . preg_replace('/[^a-z0-9_-]/i','_', $form['slug']) . '.xlsx';
$zip = new ZipArchive();
$tmpzip = tempnam(sys_get_temp_dir(), 'xz');
$zip->open($tmpzip, ZipArchive::OVERWRITE);
$files = [
  '[Content_Types].xml',
  '_rels/.rels',
  'xl/workbook.xml',
  'xl/_rels/workbook.xml.rels',
  'xl/styles.xml',
  'xl/worksheets/sheet1.xml'
];
foreach($files as $f){
  $zip->addFile("$tmp/$f", $f);
}
$zip->close();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$zipname.'"');
readfile($tmpzip);
@unlink($tmpzip);
exit;
