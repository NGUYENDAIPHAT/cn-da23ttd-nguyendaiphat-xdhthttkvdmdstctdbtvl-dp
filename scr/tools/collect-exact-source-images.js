const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const root = 'C:/xampp/htdocs/dacsanvinhlong';
const imageDir = `${root}/assets/images/products`;

const exactSourceNames = {
  'gao-st25': 'Gạo ST25 Phước Thành IV 5kg',
  'chuoi-say': 'Chuối sấy Đông Phát Food 100g',
  'mit-say': 'Mít sấy Đông Phát Food 100g',
  'tra-kho-qua-rung': 'Trà khổ qua rừng túi lọc MODICA 20 túi x 2gr',
  'sau-rieng-say': 'Sầu riêng sấy thăng hoa 6 Ri 50gr',
  'hu-ti-u-kho-sau-thanh': 'Hủ tiếu khô Sáu Thạnh 300g',
  'banh-phong-khoai-lang': 'Bánh phồng Khoai Lang Nhật Ngọc 250g'
};

function mysqlQuery(sql) {
  return execFileSync('C:/xampp/mysql/bin/mysql.exe',
    ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long','-e',sql],
    { encoding:'utf8' });
}

function extFromUrl(url) {
  const clean = url.split('?')[0].toLowerCase();
  if (clean.endsWith('.jpg') || clean.endsWith('.jpeg')) return '.jpg';
  if (clean.endsWith('.png')) return '.png';
  if (clean.endsWith('.webp')) return '.webp';
  return '.jpg';
}

async function download(url, destination) {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`HTTP ${response.status}`);
  const buffer = Buffer.from(await response.arrayBuffer());
  if (buffer.length < 500) throw new Error('File too small');
  fs.writeFileSync(destination, buffer);
  return buffer.length;
}

async function getSourcePage(url) {
  try {
    const response = await fetch(url);
    if (!response.ok) return null;
    return await response.text();
  } catch {
    return null;
  }
}

function createMissingPlaceholder(slug, name) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
<rect width="800" height="800" rx="36" fill="#f4f1e6"/>
<rect x="120" y="170" width="560" height="390" rx="32" fill="#fff" stroke="#b6bea9" stroke-width="10"/>
<circle cx="400" cy="330" r="105" fill="#e2e7d8"/>
<path d="M400 235v190M305 330h190" stroke="#8d987f" stroke-width="18" stroke-linecap="round"/>
<text x="400" y="650" text-anchor="middle" font-family="Arial" font-size="32" font-weight="700" fill="#174b26">${name.replace(/&/g,'&amp;').replace(/</g,'&lt;')}</text>
<text x="400" y="705" text-anchor="middle" font-family="Arial" font-size="24" fill="#717866">ẢNH ĐANG BỔ SUNG</text>
</svg>`;
  fs.writeFileSync(path.join(imageDir, `${slug}.svg`), svg);
  return `assets/images/products/${slug}.svg`;
}

(async () => {
  const source = JSON.parse(fs.readFileSync(`${root}/tools/products-source.json`, 'utf8'));
  const seedOutput = mysqlQuery('SELECT id,name,slug FROM products ORDER BY id');
  const products = seedOutput.split(/\r?\n/).filter(Boolean).map(line => {
    const [id,name,slug] = line.split('\t');
    return { id:Number(id),name,slug };
  });

  mysqlQuery('DELETE FROM product_images');
  const report = [];

  for (const product of products) {
    const exactName = exactSourceNames[product.slug];
    const candidate = exactName ? source.find(item => item.name === exactName) : null;

    if (!candidate) {
      const imageUrl = createMissingPlaceholder(product.slug, product.name);
      mysqlQuery(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);
      report.push({ id:product.id,name:product.name,slug:product.slug,status:'missing',reason:'Không tìm thấy tên sản phẩm khớp chính xác trên website nguồn' });
      continue;
    }

    const primaryExt = extFromUrl(candidate.image);
    const primaryName = `${product.slug}${primaryExt}`;
    const primaryPath = path.join(imageDir, primaryName);
    const imageUrl = `assets/images/products/${primaryName}`;

    try {
      await download(candidate.image, primaryPath);
      mysqlQuery(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);

      const detailName = [...fs.readFileSync(`${root}/tools/shop-page.html`, 'utf8').matchAll(/<img[^>]+alt=["']([^"']+)["'][^>]*>|<img[^>]+alt=["']([^"']+)["'][^>]*>/gi)]
        .find(match => (match[1] || match[2]) === candidate.name);
      let galleryUrls = [];
      const shopHtml = fs.readFileSync(`${root}/tools/shop-page.html`, 'utf8');
      const detailMatch = shopHtml.match(new RegExp(`<a href=["'](https?:\\/\\/dacsanvinhlong\\.vn\\/product\\/[^"']+)["'][^>]*>[^]*?<img[^>]+alt=["']${candidate.name.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')}["']`, 'i'));
      if (detailMatch) {
        const detailHtml = await getSourcePage(detailMatch[1]);
        if (detailHtml) {
          galleryUrls = [...detailHtml.matchAll(/https:\/\/dacsanvinhlong\.vn\/wp-content\/uploads\/[^"'\s<>]+?\.(?:jpg|jpeg|png|webp)/gi)]
            .map(match => match[0])
            .filter(url => !url.includes('-247x296'))
            .filter((url,index,array) => array.indexOf(url) === index)
            .slice(0,4);
        }
      }

      let sort = 2;
      for (const url of galleryUrls) {
        const ext = extFromUrl(url);
        const secondaryName = `${product.slug}-${String(sort).padStart(2,'0')}${ext}`;
        try {
          await download(url, path.join(imageDir, secondaryName));
          const secondaryUrl = `assets/images/products/${secondaryName}`;
          mysqlQuery(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${secondaryUrl}',0,${sort})`);
          sort++;
        } catch {}
      }

      report.push({
        id:product.id,name:product.name,slug:product.slug,status:'downloaded',
        sourceName:candidate.name,sourceUrl:candidate.image,
        primaryImage:imageUrl,secondaryImages:sort-2
      });
    } catch (error) {
      const imageUrl = createMissingPlaceholder(product.slug, product.name);
      mysqlQuery(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);
      report.push({ id:product.id,name:product.name,slug:product.slug,status:'missing',reason:`Không tải được ảnh: ${error.message}`,sourceUrl:candidate.image });
    }
  }

  fs.writeFileSync(`${root}/tools/exact-image-report.json`, JSON.stringify(report,null,2));
  const success = report.filter(item => item.status === 'downloaded').length;
  const missing = report.filter(item => item.status === 'missing').length;
  console.log(JSON.stringify({ success, missing, total:report.length },null,2));
})();
