const fs = require('fs');
const crypto = require('crypto');
const path = require('path');
const { execFileSync } = require('child_process');
const sharp = require('sharp');

const root = 'C:/xampp/htdocs/dacsanvinhlong';
const dir = `${root}/assets/images/products`;
const source = JSON.parse(fs.readFileSync(`${root}/tools/products-full-source.json`, 'utf8'));

const manualSource = {
  'gao-st25':'Gạo ST25 Phước Thành IV 5kg',
  'chuoi-say':'Chuối sấy Đông Phát Food 100g',
  'mit-say':'Mít sấy Đông Phát Food 100g',
  'sau-rieng-say':'Sầu riêng sấy thăng hoa 6 Ri 50gr',
  'tra-kho-qua-rung':'Trà khổ qua rừng túi lọc MODICA 20 túi x 2gr',
  'chao-phuoc-hoa':'Chao truyền thống Phước Hòa 250g',
  'hu-ti-u-kho-sau-thanh':'Hủ tiếu khô Sáu Thạnh 300g',
  'banh-phong-khoai-lang':'Bánh phồng Khoai Lang Nhật Ngọc 250g',
  'gao-lut-do':'Gạo lứt ST tím Hồng Tân 2kg',
  'bot-ca-cao':'Bột ca cao',
};

const commonsSearch = {
  'keo-dua-truyen-thong':'Vietnamese coconut candy',
  'keo-dua-sua':'Vietnamese coconut candy',
  'keo-dua-bo':'Vietnamese coconut candy',
  'keo-dua-cacao':'Vietnamese coconut candy',
  'keo-dua-la-dua':'Vietnamese coconut candy pandan',
  'keo-dua-me-den':'Vietnamese coconut candy',
  'dua-sap-tra-vinh':'Dừa sáp Tra Vinh',
  'dua-xiem-xanh':'green coconut',
  'dua-kho-lat':'dried coconut',
  'com-dua-say':'dried coconut',
  'sua-dua-lon':'coconut milk',
  'mut-dua-non':'coconut jam',
  'mang-cau-xiem':'Annona muricata',
  'mang-cau-ta':'Annona reticulata',
  'buoi-nam-roi':'Citrus maxima',
  'cam-sanh-tam-binh':'Citrus sinensis',
  'sau-rieng-ri6':'durian fruit',
  'xoai-cat-chu':'Mangifera indica',
  'chom-chom-java':'Rambutan',
  'vu-sua-lo-ren':'Chrysophyllum cainito',
  'quyt-hong-lai-vung':'Citrus tangerine',
  'chuoi-su':'banana',
  'i-nu-hoang':'guava',
  'mit-thai':'jackfruit',
  'khoai-lang-tim':'purple sweet potato',
  'khoai-lang-mat':'sweet potato',
  'gao-nang-nhen':'rice grain',
  'au-phong-rang':'roasted peanuts',
  'mang-cau-say':'dried soursop',
  'xoai-say-deo':'dried mango',
  'khoai-lang-say':'dried sweet potato',
  'tra-sen-vinh-long':'lotus tea',
  'tra-atiso':'artichoke tea',
  'nuoc-mang-cau':'soursop juice',
  'nuoc-chanh-day':'passion fruit juice',
  'tuong-hun':'Vietnamese fermented soybean sauce',
  'mam-ca-loc':'Vietnamese fish sauce',
  'nuoc-mam-b-n-tre':'fish sauce',
  't-bot-an-giang':'chili powder',
  'muoi-tom':'shrimp salt',
  'kho-ca-loc':'dried fish',
  'kho-ca-sac':'dried fish',
  'kho-tom-ca-mau':'dried shrimp',
  'kho-muc':'dried squid',
  'ca-kho-sac-boi':'dried fish',
  'nem-chua-chay':'vegetarian fermented pork',
  'banh-trang-me':'sesame rice paper',
  'banh-pia':'bánh pía',
  'banh-in':'Vietnamese bánh in',
  'banh-bo-thot-not':'Vietnamese sponge cake',
};

function mysql(sql) {
  return execFileSync('C:/xampp/mysql/bin/mysql.exe',
    ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long','-e',sql],
    { encoding:'utf8' });
}

async function getDetailImage(url) {
  try {
    const response = await fetch(url);
    if (!response.ok) return null;
    const html = await response.text();
    const gallery = [...html.matchAll(/https:\/\/dacsanvinhlong\.vn\/wp-content\/uploads\/[^"'<>\\s]+?\.(?:jpg|jpeg|png|webp)/gi)]
      .map(match => match[0].replace(/-[0-9]+x[0-9]+\./,'.'))
      .filter((value,index,array) => array.indexOf(value) === index)
      .filter(value => !/logo|cropped|banner|icon/i.test(value));
    const productGallery = gallery.find(value => !/2026\/11|\/logo/i.test(value));
    if (productGallery) return productGallery;

    const og = html.match(/<meta[^>]+property=["']og:image["'][^>]+content=["']([^"']+)["']/i)
      || html.match(/<meta[^>]+content=["']([^"']+)["'][^>]+property=["']og:image["']/i);
    if (og && !/logo|cropped|banner|icon/i.test(og[1])) return og[1].replace(/-[0-9]+x[0-9]+\./, '.');
    return gallery.find(value => !value.includes('-247x296')) || gallery[0] || null;
  } catch {
    return null;
  }
}

async function searchCommons(query) {
  const params = new URLSearchParams({
    action:'query', generator:'search', gsrsearch:query,
    gsrnamespace:'6', gsrlimit:'12', prop:'imageinfo',
    iiprop:'url|extmetadata', iiurlwidth:'1200',
    format:'json', origin:'*'
  });
  const response = await fetch(`https://commons.wikimedia.org/w/api.php?${params}`);
  if (!response.ok) return [];
  const data = await response.json();
  const pages = data.query?.pages ? Object.values(data.query.pages) : [];
  return pages.map(page => {
    const info = page.imageinfo?.[0] || {};
    const license = info.extmetadata?.LicenseShortName?.value || '';
    const usage = info.extmetadata?.UsageTerms?.value || '';
    const url = info.thumburl || info.url;
    return { title:page.title, url, license, usage };
  }).filter(item => item.url && /\.(jpg|jpeg|png|webp)(?:\?|$)/i.test(item.url));
}

async function downloadSquare(url, destination) {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`HTTP ${response.status}`);
  const input = Buffer.from(await response.arrayBuffer());
  if (input.length < 1500) throw new Error('Image too small');
  await sharp(input).resize(1000,1000,{fit:'contain',background:'#f8f5ea',withoutEnlargement:false})
    .flatten({background:'#f8f5ea'}).jpeg({quality:88,mozjpeg:true})
    .toFile(destination);
  return crypto.createHash('md5').update(fs.readFileSync(destination)).digest('hex');
}

function createProductImageFallback(name, slug) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="1000" viewBox="0 0 1000 1000">
<rect width="1000" height="1000" fill="#f8f5ea"/>
<rect x="120" y="180" width="760" height="510" rx="48" fill="#fff" stroke="#9eb18f" stroke-width="12"/>
<circle cx="500" cy="420" r="150" fill="#e8eddd"/>
<path d="M500 295v250M375 420h250" stroke="#8ca47e" stroke-width="22" stroke-linecap="round"/>
<text x="500" y="770" text-anchor="middle" font-family="Arial" font-size="42" font-weight="700" fill="#174b26">${name.replace(/&/g,'&amp;').replace(/</g,'&lt;')}</text>
<text x="500" y="835" text-anchor="middle" font-family="Arial" font-size="28" fill="#717866">Hình ảnh cần bổ sung</text>
</svg>`;
  fs.writeFileSync(path.join(dir, `${slug}.svg`), svg);
  return `assets/images/products/${slug}.svg`;
}

(async () => {
  const seedOutput = mysql('SELECT id,name,slug FROM products ORDER BY id');
  const products = seedOutput.split(/\r?\n/).filter(Boolean).map(line => {
    const [id,name,slug] = line.split('\t');
    return { id:Number(id),name,slug };
  });
  mysql('DELETE FROM product_images');
  const report = [];
  const hashes = new Map();

  for (const product of products) {
    let candidate = null;
    let sourceName = '';
    let sourceUrl = '';
    let license = '';
    let kind = '';

    if (manualSource[product.slug]) {
      sourceName = manualSource[product.slug];
      candidate = source.find(item => item.name === sourceName);
      if (candidate) {
        kind = 'manufacturer-distributor';
        sourceUrl = await getDetailImage(candidate.url) || candidate.image;
      }
    }

    if (!sourceUrl) {
      const query = commonsSearch[product.slug] || product.name;
      const commons = await searchCommons(query);
      for (const item of commons) {
        if (!item.url) continue;
        if (!item.license && !item.usage) continue;
        candidate = item;
        sourceUrl = item.url;
        sourceName = item.title;
        license = `${item.license}; ${item.usage}`;
        kind = 'wikimedia-commons';
        break;
      }
    }

    let result;
    if (!sourceUrl) {
      const imageUrl = createProductImageFallback(product.name, product.slug);
      mysql(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);
      result = { id:product.id,name:product.name,slug:product.slug,status:'missing',reason:'Không có ảnh được phép sử dụng phù hợp chính xác' };
    } else {
      const destination = path.join(dir, `${product.slug}.jpg`);
      try {
        const hash = await downloadSquare(sourceUrl,destination);
        if ([...hashes.values()].includes(hash)) {
          fs.unlinkSync(destination);
          throw new Error('Ảnh trùng với sản phẩm đã tải');
        }
        hashes.set(product.id,hash);
        const imageUrl = `assets/images/products/${product.slug}.jpg`;
        mysql(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);
        result = { id:product.id,name:product.name,slug:product.slug,status:'downloaded',kind,sourceName,sourceUrl,license };
      } catch (error) {
        const imageUrl = createProductImageFallback(product.name, product.slug);
        mysql(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES(${product.id},'${imageUrl}',1,1)`);
        result = { id:product.id,name:product.name,slug:product.slug,status:'missing',reason:error.message,sourceUrl };
      }
    }
    report.push(result);
  }

  fs.writeFileSync(`${root}/tools/final-real-image-report.json`, JSON.stringify(report,null,2));
  console.log(JSON.stringify({
    total:report.length,
    downloaded:report.filter(item => item.status==='downloaded').length,
    missing:report.filter(item => item.status==='missing').length
  },null,2));
})();
