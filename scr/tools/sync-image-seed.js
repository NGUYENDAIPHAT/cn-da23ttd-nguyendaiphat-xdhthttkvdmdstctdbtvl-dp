const fs = require('fs');
const { execFileSync } = require('child_process');

const root = 'C:/xampp/htdocs/dacsanvinhlong';
const sqlFile = `${root}/database/dac_san_vinh_long.sql`;
let sql = fs.readFileSync(sqlFile, 'utf8');

const output = execFileSync('C:/xampp/mysql/bin/mysql.exe',
  ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long',
   '-e',"SELECT product_id,image_url,is_primary,sort_order FROM product_images ORDER BY product_id,sort_order"],
  { encoding:'utf8' });

sql = sql.replace(/INSERT INTO product_images\(product_id,image_url,is_primary,sort_order\)[^;\n]*;\n?/g, '');
let inserts = '';
for (const line of output.split(/\r?\n/).filter(Boolean)) {
  const [productId,imageUrl,isPrimary,sortOrder] = line.split('\t');
  inserts += `INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES (${productId},'${imageUrl}',${isPrimary},${sortOrder});\n`;
}
sql += `\n-- Ảnh chính xác hoặc placeholder đánh dấu bổ sung\n${inserts}`;
fs.writeFileSync(sqlFile, sql);
console.log(`Synced ${output.split(/\r?\n/).filter(Boolean).length} image records into SQL seed`);
