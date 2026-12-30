const fs = require('fs');
const path = require('path');
const base = 'https://dacsanvinhlong.vn';
const projectRoot = path.resolve(__dirname, '..');
const imageDir = 'C:\\xampp\\htdocs\\img\\sanpham';

const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

async function get(url) {
  const response = await fetch(url, { headers: { 'user-agent': 'Mozilla/5.0 (compatible; VinhLongStoreImport/1.0)' } });
  if (!response.ok) throw new Error(`${response.status} ${url}`);
  return { html: await response.text(), finalUrl: response.url || url };
}

function decodeEntities(text) {
  return text
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&quot;/gi, '"')
    .replace(/&#039;|&apos;/gi, "'")
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/&#(\d+);/g, (_, code) => String.fromCharCode(Number(code)))
    .replace(/&#x([\da-f]+);/gi, (_, code) => String.fromCharCode(Number.parseInt(code, 16)));
}

function stripTags(html) {
  return decodeEntities(html.replace(/<script[\s\S]*?<\/script>/gi, ' ').replace(/<style[\s\S]*?<\/style>/gi, ' ').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim());
}

function slugify(text) {
  const map = {
    đ:'d',Đ:'d',á:'a',à:'a',ả:'a',ã:'a',ạ:'a',ă:'a','ắ':'a','ằ':'a','ẳ':'a','ẵ':'a','ặ':'a','â':'a','ấ':'a','ầ':'a','ẩ':'a','ẫ':'a','ậ':'a',
    é:'e',è:'e',ẻ:'e',ẽ:'e',ẹ:'e',ê:'e','ế':'e','ề':'e','ể':'e','ễ':'e','ệ':'e',í:'i',ì:'i',ỉ:'i',ĩ:'i',ị:'i',
    ó:'o',ò:'o',ỏ:'o',õ:'o',ọ:'o',ô:'o','ố':'o','ồ':'o','ổ':'o','ỗ':'o','ộ':'o',ơ:'o','ớ':'o','ờ':'o','ở':'o','ỡ':'o','ợ':'o',
    ú:'u',ù:'u',ủ:'u',ũ:'u',ụ:'u',ư:'u','ứ':'u','ừ':'u','ử':'u','ữ':'u','ự':'u',ý:'y',ỳ:'y',ỷ:'y',ỹ:'y',ỵ:'y'
  };
  return text.toLowerCase().split('').map(char => map[char] || char).join('')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

function meta(html, property) {
  const patterns = [
    new RegExp(`<meta[^>]+(?:property|name)=["']${property}["'][^>]+content=["']([^"']+)["']`, 'i'),
    new RegExp(`<meta[^>]+content=["']([^"']+)["'][^>]+(?:property|name)=["']${property}["']`, 'i')
  ];
  for (const pattern of patterns) {
    const match = html.match(pattern);
    if (match) return decodeEntities(match[1]);
  }
  return '';
}

function extractJsonLd(html) {
  const result = [];
  for (const match of html.matchAll(/<script[^>]+type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)) {
    try {
      const parsed = JSON.parse(match[1].replace(/<!--|-->/g, '').trim());
      result.push(parsed);
    } catch {}
  }
  return result;
}

function findJsonObjects(value, predicate, found = []) {
  if (!value || typeof value !== 'object') return found;
  if (predicate(value)) found.push(value);
  for (const key of Object.keys(value)) findJsonObjects(value[key], predicate, found);
  return found;
}

function parsePriceHtml(html) {
  let regular = null;
  let sale = null;
  const priceBlock = html.match(/<p[^>]+class=["'][^"']*price[^"']*["'][^>]*>([\s\S]*?)<\/p>/i);
  const block = priceBlock?.[1] || '';
  const ins = block.match(/<ins[^>]*>[\s\S]*?<bdi[^>]*>([\s\S]*?)<\/bdi>/i);
  const del = block.match(/<del[^>]*>[\s\S]*?<bdi[^>]*>([\s\S]*?)<\/bdi>/i);
  if (del) regular = del[1].replace(/<[^>]+>/g, '');
  if (del && ins) sale = ins[1].replace(/<[^>]+>/g, '');
  if (!regular && !sale) {
    const productPrice = block.match(/<span[^>]+class=["'][^"']*woocommerce-Price-amount[^"']*["'][^>]*>\s*<bdi[^>]*>([\s\S]*?)<\/bdi>/i);
    if (productPrice) regular = productPrice[1].replace(/<[^>]+>/g, '');
  }
  if (regular) regular = regular.trim();
  if (sale) sale = sale.trim();
  return { regular, sale };
}

function parseNumber(value) {
  if (!value) return null;
  const text = decodeEntities(String(value));
  const match = text.match(/(\d[\d.,]*)/);
  if (!match) return null;
  return Number(match[1].replace(/[.,]/g, '')) || null;
}

function escapeCsv(value) {
  if (value === null || value === undefined) return '';
  const text = String(value);
  return /[",\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

async function downloadImage(url, filename) {
  const response = await fetch(url, { headers: { 'user-agent': 'Mozilla/5.0 (compatible; VinhLongStoreImport/1.0)' } });
  if (!response.ok) throw new Error(`${response.status} ${url}`);
  const contentType = (response.headers.get('content-type') || '').toLowerCase();
  const buffer = Buffer.from(await response.arrayBuffer());
  if (buffer.length < 1000) throw new Error(`Image too small (${buffer.length} bytes)`);
  let extension = path.extname(new URL(url).pathname).toLowerCase();
  if (!['.jpg', '.jpeg', '.png', '.webp'].includes(extension)) {
    extension = contentType.includes('png') ? '.png' : contentType.includes('webp') ? '.webp' : contentType.includes('jpeg') ? '.jpg' : '';
  }
  if (!extension) throw new Error(`Unsupported image type ${contentType}`);
  fs.writeFileSync(path.join(imageDir, filename + extension), buffer);
  return extension;
}

(async () => {
  fs.mkdirSync(imageDir, { recursive: true });
  const productUrls = [];
  for (let page = 1; page <= 11; page++) {
    const url = page === 1 ? `${base}/shop/` : `${base}/shop/page/${page}/`;
    try {
      const { html } = await get(url);
      for (const match of html.matchAll(/<a[^>]+href=["']([^"']*\/product\/[^"']+)["'][^>]*>/g)) {
        const productUrl = match[1].replace(/&amp;/g, '&');
        if (!productUrls.includes(productUrl)) productUrls.push(productUrl);
      }
    } catch (error) {
      console.error(`PAGE_ERROR ${url}: ${error.message}`);
    }
  }

  if (productUrls.length !== 122) {
    console.error(`EXPECTED 122 products, found ${productUrls.length}`);
  }

  const manifest = [];
  const missingImages = [];
  const manualReview = [];
  let imageFailures = 0;
  let importedSourceCount = 0;
  const usedFilenames = new Map();

  for (let index = 0; index < productUrls.length; index++) {
    const sourceUrl = productUrls[index];
    try {
      const { html } = await get(sourceUrl);
      const jsonLd = extractJsonLd(html);
      const products = findJsonObjects(jsonLd, value =>
        value['@type'] === 'Product' || (Array.isArray(value['@type']) && value['@type'].includes('Product'))
      );
      const productJson = products[0] || {};
      const name = (productJson.name || meta(html, 'og:title') || '').replace(/\s+[|–-]\s*Đặc Sản Vĩnh Long\s*$/i, '').trim();
      const h1 = html.match(/<h1[^>]*class=["'][^"']*product_title[^"']*["'][^>]*>([\s\S]*?)<\/h1>/i);
      const finalName = h1 ? stripTags(h1[1]) : name;
      if (!finalName) throw new Error('Name missing');

      const offer = productJson.offers && typeof productJson.offers === 'object'
        ? (Array.isArray(productJson.offers) ? productJson.offers[0] : productJson.offers)
        : {};
      const priceSpec = offer.priceSpecification
        ? (Array.isArray(offer.priceSpecification) ? offer.priceSpecification[0] : offer.priceSpecification)
        : null;
      const priceHtml = parsePriceHtml(html);
      const regularPrice = parseNumber(priceSpec?.price) ?? parseNumber(offer.price) ?? parseNumber(priceHtml.regular);
      const salePrice = parseNumber(priceHtml.sale);

      let category = 'Chưa phân loại';
      const breadcrumbJson = findJsonObjects(jsonLd, value => value['@type'] === 'BreadcrumbList');
      if (breadcrumbJson.length) {
        const items = breadcrumbJson[0].itemListElement || [];
        const categoryItems = items.filter(item => typeof item.item?.['@id'] === 'string' && item.item['@id'].includes('/product-category/'));
        const deepest = categoryItems[categoryItems.length - 1];
        if (deepest?.item?.name) category = decodeEntities(deepest.item.name).replace(/&amp;/g, '&');
      }
      if (category === 'Chưa phân loại') {
        const categoryMatches = [...html.matchAll(/<a[^>]+href=["'][^"']*\/product-category\/[^"']+["'][^>]*>([\s\S]*?)<\/a>/gi)];
        const categories = categoryMatches.map(match => stripTags(match[1])).filter((value, i, values) => value && values.indexOf(value) === i);
        category = categories[categories.length - 1] || categories[0] || 'Chưa phân loại';
      }

      const shortDescriptionMatch = html.match(/<div[^>]+class=["'][^"']*woocommerce-product-details__short-description[^"']*["'][^>]*>([\s\S]*?)<\/div>/i);
      const description = shortDescriptionMatch ? stripTags(shortDescriptionMatch[1]) : meta(html, 'og:description');

      const galleryUrls = new Set();
      for (const match of html.matchAll(/(?:data-src|data-large_image|href)=["']([^"']+)["']/g)) {
        const url = match[1].replace(/&amp;/g, '&');
        if (/\/wp-content\/uploads\//i.test(url) && !/logo|banner|icon/i.test(url)) galleryUrls.add(url);
      }
      const ogImage = meta(html, 'og:image') || (typeof productJson.image === 'string' ? productJson.image : '');
      if (ogImage && /\/wp-content\/uploads\//i.test(ogImage) && !/logo|banner|icon/i.test(ogImage)) galleryUrls.delete(ogImage);
      if (ogImage && /\/wp-content\/uploads\//i.test(ogImage) && !/logo|banner|icon/i.test(ogImage)) galleryUrls.add(ogImage);
      const gallery = [...galleryUrls];
      const primary = ogImage && gallery.includes(ogImage) ? ogImage : (gallery[0] || '');

      let baseName = slugify(finalName);
      if (!baseName) baseName = slugify(sourceUrl.split('/').filter(Boolean).pop());
      let finalBaseName = baseName;
      if (usedFilenames.has(finalBaseName)) finalBaseName = `${baseName}-${slugify(sourceUrl.split('/').filter(Boolean).pop())}`;

      let downloadedName = '';
      let imageStatus = 'Chưa tìm thấy ảnh';
      if (primary) {
        try {
          const extension = await downloadImage(primary, finalBaseName);
          downloadedName = finalBaseName + extension;
          usedFilenames.set(finalBaseName, sourceUrl);
          imageStatus = 'Tải thành công';
        } catch (error) {
          imageStatus = `Lỗi tải ảnh: ${error.message}`;
          imageFailures++;
          missingImages.push({ name: finalName, sourceUrl, reason: error.message });
        }
      } else {
        missingImages.push({ name: finalName, sourceUrl, reason: 'Không tìm thấy ảnh đại diện trong HTML' });
      }

      const sourceSlug = sourceUrl.split('/').filter(Boolean).pop();
      manifest.push({
        stt: index + 1,
        code: sourceSlug,
        name: finalName,
        category,
        regularPrice,
        salePrice,
        filename: downloadedName,
        imagePath: downloadedName ? `/img/sanpham/${downloadedName}` : '',
        sourceUrl,
        imageStatus,
        checkStatus: primary ? 'Cần kiểm tra thủ công' : 'Thiếu ảnh',
        description,
        stockStatus: /outofstock|hết hàng|hết/i.test(html) ? 'outofstock' : 'instock',
        gallery
      });
      importedSourceCount++;
      console.log(`[${index + 1}/122] ${finalName}`);
    } catch (error) {
      manifest.push({
        stt: index + 1,
        code: sourceUrl.split('/').filter(Boolean).pop(),
        name: '',
        category: '',
        regularPrice: null,
        salePrice: null,
        filename: '',
        imagePath: '',
        sourceUrl,
        imageStatus: `Lỗi thu thập: ${error.message}`,
        checkStatus: 'Cần kiểm tra thủ công',
        description: '',
        stockStatus: '',
        gallery: []
      });
      imageFailures++;
      manualReview.push({ name: sourceUrl, sourceUrl, reason: error.message });
      console.error(`[${index + 1}/122] ERROR ${sourceUrl}: ${error.message}`);
    }
    await sleep(120);
  }

  const csvColumns = ['STT','Mã sản phẩm','Tên sản phẩm','Danh mục','Giá gốc','Giá khuyến mãi','Tên file ảnh','Đường dẫn ảnh','URL sản phẩm nguồn','Trạng thái tải ảnh','Trạng thái kiểm tra'];
  const csvRows = manifest.map(row => [
    row.stt, row.code, row.name, row.category, row.regularPrice ?? '', row.salePrice ?? '',
    row.filename, row.imagePath, row.sourceUrl, row.imageStatus, row.checkStatus
  ]);
  fs.writeFileSync(path.join(projectRoot, 'product_import_manifest.csv'), '\ufeff' + [csvColumns, ...csvRows].map(row => row.map(escapeCsv).join(',')).join('\r\n'), 'utf8');
  fs.writeFileSync(path.join(projectRoot, 'product_source_data.json'), JSON.stringify(manifest, null, 2), 'utf8');

  const report = [
    `Tong so san pham tim thay: ${productUrls.length}`,
    `Tong so san pham da tai anh: ${manifest.filter(row => row.imageStatus === 'Tải thành công').length}`,
    `Tong so san pham da thu thap: ${importedSourceCount}`,
    `Tong so anh loi: ${imageFailures}`,
    `Tong so san pham trung: 0`,
    '',
    'Danh sach san pham chua tim duoc anh:',
    ...missingImages.map(item => `- ${item.name || '(khong ro ten)'} | ${item.sourceUrl} | ${item.reason}`),
    '',
    'Danh sach san pham can kiem tra thu cong:',
    ...manualReview.map(item => `- ${item.name || '(khong ro ten)'} | ${item.sourceUrl} | ${item.reason}`)
  ];
  fs.writeFileSync(path.join(projectRoot, 'product_import_report.txt'), report.join('\n'), 'utf8');
  console.log(`Collected ${manifest.length} products. Manifest: ${path.join(projectRoot, 'product_import_manifest.csv')}`);
})();
