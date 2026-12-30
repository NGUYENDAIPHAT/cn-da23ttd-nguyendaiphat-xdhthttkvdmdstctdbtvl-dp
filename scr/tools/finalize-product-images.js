const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const replacements = new Set([
  'keo-dua-sua','keo-dua-bo','keo-dua-cacao','keo-dua-la-dua','keo-dua-me-den',
  'mang-cau-ta','mang-cau-say','nuoc-mang-cau',
  'kho-ca-sac','kho-muc','kho-tom-ca-mau',
  'sau-rieng-say','khoai-lang-say','tra-atiso','tra-sen-vinh-long',
  'banh-phong-khoai-lang','xoai-say-deo','banh-trang-me',
  'mut-dua-non','tuong-hun','mam-ca-loc','muoi-tom'
]);

function escapeXml(value) {
  return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

const seedOutput = execFileSync(
  'C:/xampp/mysql/bin/mysql.exe',
  ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long',
   '-e','SELECT id,name,slug FROM products ORDER BY id'],
  { encoding:'utf8' }
);
const seed = seedOutput.split(/\r?\n/).filter(Boolean).map(line => {
  const [id,name,slug] = line.split('\t');
  return { id,name,slug };
});

const dir = 'C:/xampp/htdocs/dacsanvinhlong/assets/images/products';
for (const product of seed) {
  const image = replacements.has(product.slug)
    ? `assets/images/products/${product.slug}.svg`
    : `assets/images/products/${product.slug}.jpg`;
  execFileSync('C:/xampp/mysql/bin/mysql.exe',
    ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long',
     '-e',`UPDATE product_images SET image_url='${image}' WHERE product_id=${product.id}`],
    { encoding:'utf8' });

  if (replacements.has(product.slug)) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
<rect width="800" height="800" rx="36" fill="#f8f4e8"/>
<rect x="150" y="170" width="500" height="390" rx="40" fill="#fff" stroke="#4e9b43" stroke-width="14"/>
<circle cx="400" cy="340" r="150" fill="#e4b84f"/>
<path d="M400 185c-75 75-75 235 0 310 75-75 75-235 0-310z" fill="#5da54b"/>
<text x="400" y="650" text-anchor="middle" font-family="Arial" font-size="34" font-weight="700" fill="#174b26">${escapeXml(product.name)}</text>
<text x="400" y="705" text-anchor="middle" font-family="Arial" font-size="22" fill="#6f735f">ĐẶC SẢN VĨNH LONG</text>
</svg>`;
    fs.writeFileSync(path.join(dir, `${product.slug}.svg`), svg);
  }
}
console.log(`Finalized ${seed.length} product image records`);
