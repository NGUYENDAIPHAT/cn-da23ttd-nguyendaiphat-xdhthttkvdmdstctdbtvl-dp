const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const dir = 'C:/xampp/htdocs/dacsanvinhlong/assets/images/products';
const output = execFileSync('C:/xampp/mysql/bin/mysql.exe',
  ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long',
   '-e',"SELECT image_url FROM product_images"],
  { encoding:'utf8' });
const referenced = new Set(output.split(/\r?\n/).filter(Boolean).map(url => path.basename(url)));
let removed = 0;
for (const file of fs.readdirSync(dir)) {
  if (!referenced.has(file)) {
    fs.unlinkSync(path.join(dir,file));
    removed++;
  }
}
console.log(`Removed ${removed} unreferenced product image files`);
