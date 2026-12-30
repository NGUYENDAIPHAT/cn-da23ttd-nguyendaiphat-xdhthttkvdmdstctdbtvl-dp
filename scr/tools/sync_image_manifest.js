const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const { execFileSync } = require('child_process');

const projectRoot = path.resolve(__dirname, '..');
const manifestSource = path.join(projectRoot, 'product_import_manifest.csv');
const sourceJsonPath = path.join(projectRoot, 'product_source_data.json');

function parseCsv(text) {
  text = text.replace(/^\uFEFF/, '');
  const rows = [];
  let row = [];
  let field = '';
  let quoted = false;
  for (let i = 0; i < text.length; i++) {
    const char = text[i];
    if (char === '"' && quoted && text[i + 1] === '"') {
      field += '"';
      i++;
    } else if (char === '"') {
      quoted = !quoted;
    } else if (char === ',' && !quoted) {
      row.push(field);
      field = '';
    } else if ((char === '\n' || char === '\r') && !quoted) {
      if (char === '\r' && text[i + 1] === '\n') i++;
      row.push(field);
      field = '';
      if (row.some(value => value !== '')) rows.push(row);
      row = [];
    } else {
      field += char;
    }
  }
  if (field !== '' || row.length) {
    row.push(field);
    if (row.some(value => value !== '')) rows.push(row);
  }
  return rows;
}

function csv(value) {
  const text = value === null || value === undefined ? '' : String(value);
  return /[",\r\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

const csvRows = parseCsv(fs.readFileSync(manifestSource, 'utf8'));
const headers = csvRows.shift();
const sourceManifest = csvRows.map(values => Object.fromEntries(headers.map((header, index) => [header, values[index] || ''])));
const sourceData = JSON.parse(fs.readFileSync(sourceJsonPath, 'utf8'));
const sourceByCode = new Map(sourceData.map(item => [item.code, item]));

const sql = "SELECT p.id,p.name,p.sku,c.name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id>=61 ORDER BY p.id";
const dbText = execFileSync('C:\\xampp\\mysql\\bin\\mysql.exe', ['--default-character-set=utf8mb4', '-u', 'root', '-N', '-B', 'dac_san_vinh_long', '-e', sql], { encoding: 'utf8' });
const dbByCode = new Map();
for (const line of dbText.trim().split(/\r?\n/).filter(Boolean)) {
  const [id, name, sku, category] = line.split('\t');
  dbByCode.set(sku, { id, name, category });
}

const imageDir = 'C:\\xampp\\htdocs\\img\\sanpham';
const files = fs.readdirSync(imageDir).filter(file => /\.(jpg|jpeg|png|webp)$/i.test(file));
const hashMap = new Map();
for (const file of files) {
  const hash = crypto.createHash('sha256').update(fs.readFileSync(path.join(imageDir, file))).digest('hex');
  if (!hashMap.has(hash)) hashMap.set(hash, []);
  hashMap.get(hash).push(file);
}
const duplicateFiles = new Set();
for (const group of hashMap.values()) {
  if (group.length > 1) group.forEach(file => duplicateFiles.add(file));
}

const outputHeader = ['ID sản phẩm','Tên sản phẩm','Danh mục','Tên file ảnh','Đường dẫn ảnh','Ảnh chính','Các ảnh phụ','Trạng thái kiểm tra'];
const outputRows = [outputHeader];
const manual = [];
const missing = [];
let valid = 0;

for (const row of sourceManifest) {
  const code = row['Mã sản phẩm'];
  const db = dbByCode.get(code);
  const name = db?.name || row['Tên sản phẩm'];
  const category = db?.category || row['Danh mục'];
  const filename = row['Tên file ảnh'];
  const imagePath = row['Đường dẫn ảnh'];
  const source = sourceByCode.get(code);
  const imageExists = filename ? fs.existsSync(path.join(imageDir, filename)) : false;
  const duplicate = duplicateFiles.has(filename);
  let status = 'Đã kiểm tra';
  if (!imageExists) {
    status = 'Thiếu ảnh';
    missing.push(name);
  } else if (duplicate) {
    status = 'Cần kiểm tra thủ công - trùng nội dung';
    manual.push(name);
  } else {
    valid++;
  }
  const extraImages = source?.gallery?.filter(url => typeof url === 'string' && /\/wp-content\/uploads\//i.test(url)).join(' | ') || '';
  outputRows.push([db?.id || '', name, category, filename, imagePath, filename ? 'Có' : 'Không', extraImages, status]);
}

fs.writeFileSync(path.join(projectRoot, 'product_image_mapping.csv'), '\uFEFF' + outputRows.map(row => row.map(csv).join(',')).join('\r\n'), 'utf8');

const report = [
  `Tong so anh da tim thay: ${files.length}`,
  `Tong so anh hop le: ${valid}`,
  `Tong so san pham da ghep dung anh: ${outputRows.length - 1 - missing.length - manual.length}`,
  `Tong so anh bi trung noi dung: ${duplicateFiles.size}`,
  `Tong so san pham thieu anh: ${missing.length}`,
  `Tong so duong dan anh loi: ${missing.length}`,
  '',
  'Danh sach san pham can kiem tra thu cong:',
  ...(manual.length ? manual.map(name => `- ${name}`) : ['Khong co']),
  '',
  'Danh sach san pham thieu anh:',
  ...(missing.length ? missing.map(name => `- ${name}`) : ['Khong co'])
];
fs.writeFileSync(path.join(projectRoot, 'product_image_audit_report.txt'), report.join('\n'), 'utf8');

console.log(JSON.stringify({ found: files.length, valid, duplicateImageFiles: duplicateFiles.size, missing: missing.length, manual: manual.length }, null, 2));
