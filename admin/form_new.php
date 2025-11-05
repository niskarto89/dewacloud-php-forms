<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
?>
<!doctype html><html><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/style.css">
<title>Buat Form</title></head><body>
<div class="container">
  <a href="/admin/dashboard.php" class="small">← Kembali</a>
  <div class="card">
    <h2>Buat Form</h2>
    <form method="post" action="/admin/form_save.php" id="formBuilder">
      <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <label>Judul Form</label>
      <input type="text" name="title" required>
      <label>Deskripsi</label>
      <textarea name="description" rows="3"></textarea>
      <label>Slug (unik, untuk URL)</label>
      <input type="text" name="slug" required pattern="[a-z0-9-]+" placeholder="contoh: pendaftaran-alumni">
<?php $presets = ['custom'=>null,'emerald'=>'#10B981','indigo'=>'#6366F1','amber'=>'#F59E0B','rose'=>'#F43F5E']; ?>
<div class="field-row">
  <div>
    <label>Buka dari (opsional)</label>
    <input type="datetime-local" name="open_at">
  </div>
  <div>
    <label>Tutup pada (opsional)</label>
    <input type="datetime-local" name="close_at">
  </div>
  <div>
    <label>Tema warna (hex, mis. #2563eb)</label>
    <input type="text" name="theme_color" placeholder="#2563eb">
  </div>
  <div>
    <label>Kuota Respon (opsional)</label>
    <input type="number" name="max_responses" min="1" placeholder="mis. 500">
  </div>
</div>
<div class="field-row">
  <div>
    <label>Tema preset</label>
    <select name="theme_preset" id="theme_preset" onchange="applyPreset()">
      <option value="custom">Custom</option>
      <option value="emerald">Emerald</option>
      <option value="indigo">Indigo</option>
      <option value="amber">Amber</option>
      <option value="rose">Rose</option>
    </select>
  </div>
  <div>
    <label>Preview Tema</label>
    <div id="theme_preview" style="height:42px;border-radius:10px;border:1px solid #e5e7eb;"></div>
  </div>
</div>
<script>
function applyPreset(){
  var preset=document.getElementById("theme_preset").value;
  var color=document.querySelector("input[name=theme_color]").value;
  var map={emerald:"#10B981",indigo:"#6366F1",amber:"#F59E0B",rose:"#F43F5E"};
  if(preset!=="custom"){ color=map[preset]; document.querySelector("input[name=theme_color]").value=color; }
  document.getElementById("theme_preview").style.background=color||"#2563eb";
}
document.addEventListener("DOMContentLoaded",applyPreset);
</script>


      <hr class="sep">
      <h3>Field</h3>
      <div id="fields"></div>
      <div>
      <label>Limit 1 Respon per Email?</label>
      <select name="fields[${idx}][unique_per_email]"><option value="0">Tidak</option><option value="1">Ya</option></select>
    </div>
    <div class="field-controls">
        <select id="ftype">
          <option value="text">Text</option>
          <option value="number">Number</option>
          <option value="textarea">Textarea</option>
          <option value="radio">Radio</option>
          <option value="checkbox">Checkbox</option>
          <option value="date">Date</option>
          <option value="file">File</option>
          <option value="email">Email</option>
        </select>
        <button type="button" class="btn" onclick="addField()">Tambah Field</button>
      </div>
      <p class="small">Untuk radio/checkbox, pisahkan opsi dengan koma (,) saat mengisi.</p>
      <div style="margin-top:12px"><button class="btn" type="submit">Simpan Form</button></div>
    </form>
  </div>
</div>
<script>
let idx=0;
function addField(pref={}){
  const wrap=document.getElementById('fields');
  const t=pref.field_type||document.getElementById('ftype').value;
  const div=document.createElement('div');
  div.className='field-row card';
  div.innerHTML=`
    <div>
      <label>Label</label>
      <input type="text" name="fields[${idx}][label]" required>
    </div>
    <div>
      <label>Tipe</label>
      <input type="text" readonly value="${t}">
      <input type="hidden" name="fields[${idx}][field_type]" value="${t}">
    </div>
    <div>
      <label>Opsi (radio/checkbox, pisahkan koma)</label>
      <input type="text" name="fields[${idx}][options]" placeholder="opsi1, opsi2">
    </div>
    <div>
      <label>Regex Pattern (opsional)</label>
      <input type="text" name="fields[${idx}][pattern]" placeholder="mis: ^[0-9]{4}$">
    </div>
    <div>
      <label>Min / Max (angka)</label>
      <input type="text" name="fields[${idx}][min_value]" placeholder="min"> / <input type="text" name="fields[${idx}][max_value]" placeholder="max">
    </div>
    <div>
      <label>Min / Max Length (teks/email)</label>
      <input type="text" name="fields[${idx}][min_length]" placeholder="min len"> / <input type="text" name="fields[${idx}][max_length]" placeholder="max len">
    </div>
    <div>
      <label>Wajib?</label>
      <select name="fields[${idx}][required]"><option value="0">Tidak</option><option value="1">Ya</option></select>
    </div>
    <div>
      <label>Limit 1 Respon per Email?</label>
      <select name="fields[${idx}][unique_per_email]"><option value="0">Tidak</option><option value="1">Ya</option></select>
    </div>
    <div class="field-controls">
      <button type="button" class="btn secondary" onclick="this.closest('.field-row').remove()">Hapus</button>
    </div>
  `;
  wrap.appendChild(div); idx++;
}
</div>
<div class="field-row">
  <div>
    <label>Zona waktu</label>
    <select id="tz_presets" onchange="applyTzPreset()">
      <option value="">Pilih preset...</option>
      <option>Asia/Jakarta</option>
      <option>Asia/Makassar</option>
      <option>Asia/Jayapura</option>
      <option>Asia/Singapore</option>
      <option>Asia/Bangkok</option>
      <option>UTC</option>
    </select>
  </div>
  <div>
    <label>Atau tulis manual (IANA)</label>
    <input type="text" name="timezone_str" placeholder="mis. Asia/Jakarta">
    <p class="small">Waktu buka/tutup akan ditafsirkan pada zona ini.</p>
  </div>
</div>
<script>
function applyTzPreset(){
  var v=document.getElementById("tz_presets").value;
  if(v) document.querySelector("input[name=timezone_str]").value=v;
}
</script>
</script>
</body></html>
