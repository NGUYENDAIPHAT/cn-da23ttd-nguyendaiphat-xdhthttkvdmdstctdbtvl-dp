const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

function normalize(value) {
  return value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();
}

function score(target, candidate) {
  const stop = new Set(['dong', 'san', 'cac', 'loai', 'truyen', 'thong', 'long', 'vinh', 'g']);
  const a = normalize(target).split(' ').filter(word => word.length > 1 && !stop.has(word));
  const b = normalize(candidate).split(' ').filter(word => word.length > 1);
  let points = 0;
  for (const word of a) if (b.includes(word)) points += 3;
  for (const word of a) if (b.some(value => value.includes(word) || word.includes(value))) points += 1;
  if (normalize(target) === normalize(candidate)) points += 20;
  return points;
}

async function download(url, destination) {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`HTTP ${response.status}: ${url}`);
  const buffer = Buffer.from(await response.arrayBuffer());
  if (buffer.length < 1000) throw new Error(`Invalid image: ${url}`);
  fs.writeFileSync(destination, buffer);
}

async function commonsImage(name) {
  const params = new URLSearchParams({
    action: 'query',
    generator: 'search',
    gsrsearch: name,
    gsrnamespace: '6',
    gsrlimit: '5',
    prop: 'imageinfo',
    iiprop: 'url',
    iiurlwidth: '800',
    format: 'json'
  });
  const response = await fetch(`https://commons.wikimedia.org/w/api.php?${params}`);
  if (!response.ok) return null;
  const data = await response.json();
  const pages = data.query?.pages ? Object.values(data.query.pages) : [];
  for (const page of pages) {
    const url = page.imageinfo?.[0]?.thumburl || page.imageinfo?.[0]?.url;
    if (url && /\.(jpg|jpeg|png|webp)$/i.test(url)) return url;
  }

  return null;
}

async function bingImage(name) {
  const url = `https://www.bing.com/images/search?q=${encodeURIComponent(name)}&form=HDRSC2`;
  const response = await fetch(url, { headers: { 'User-Agent': 'Mozilla/5.0' } });
  if (!response.ok) return null;
  const html = await response.text();
  const matches = [...html.matchAll(/murl&quot;:&quot;(https?:[^&]+?)&quot;|&quot;murl&quot;:&quot;(https?:[^&]+?)&quot;|mediaurl=([^&"]+)/gi)];
  for (const match of matches) {
    let image = (match[1] || match[2] || match[3] || '').replace(/\\u0026/g, '&');
    image = image.replace(/&amp;/g, '&');
    if (/\.(jpg|jpeg|png|webp)(?:\?|$)/i.test(image)) return image;
  }
  const fallback = html.match(/mediaurl=([^&]+)/i);
  return fallback ? decodeURIComponent(fallback[1]) : null;
}

(async () => {
  const source = JSON.parse(fs.readFileSync('C:/xampp/htdocs/dacsanvinhlong/tools/products-source.json', 'utf8'));
  const seedOutput = execFileSync(
    'C:/xampp/mysql/bin/mysql.exe',
    ['--default-character-set=utf8mb4', '-u', 'root', '-N', '-B', 'dac_san_vinh_long',
      '-e', 'SELECT id,name,slug FROM products ORDER BY id'],
    { encoding: 'utf8' }
  );
  const seed = seedOutput.split(/\r?\n/).filter(Boolean).map(line => {
    const [id, name, slug] = line.split('\t');
    return { id, name, slug };
  });
  const imageDir = 'C:/xampp/htdocs/dacsanvinhlong/assets/images/products';
  const report = [];

  for (const product of seed) {
    let selected = null;
    let bestScore = -1;
    for (const candidate of source) {
      const value = score(product.name, candidate.name);
      if (value > bestScore) {
        bestScore = value;
        selected = candidate;
      }
    }

    let url = bestScore >= 6 ? selected.image : null;
    let sourceType = url ? 'local-catalog' : 'commons';
    if (!url) url = await commonsImage(`${product.name} Vietnam`);
    if (!url) url = await bingImage(`${product.name} Việt Nam`);
    if (!url) {
      const fallbackQueries = {
        'Dừa xiêm xanh': 'dừa xiêm xanh',
        'Ổi Nữ Hoàng': 'ổi nữ hoàng',
        'Tương Hủn': 'tương hủn',
        'Cam sành Tam Bình': 'cam sành',
        'Mắm cá lóc': 'mắm cá lóc',
        'Cá khô sặc bổi': 'cá khô sặc',
        'Nem chua chay': 'nem chua',
        'Bánh pía': 'bánh pía Sóc Trăng',
        'Bánh in': 'bánh in'
      };
      if (fallbackQueries[product.name]) url = await bingImage(fallbackQueries[product.name]);
    }

    if (!url) {
      report.push({ ...product, status: 'missing', score: bestScore });
      continue;
    }

    const destination = path.join(imageDir, `${product.slug}.jpg`);
    try {
      await download(url, destination);
      report.push({ ...product, status: 'downloaded', source: sourceType, score: bestScore, url });
    } catch (error) {
      report.push({ ...product, status: 'failed', score: bestScore, url, error: error.message });
    }
  }

  fs.writeFileSync(
    'C:/xampp/htdocs/dacsanvinhlong/tools/image-download-report.json',
    JSON.stringify(report, null, 2)
  );
  console.log(report.map(item => `${item.id}\t${item.status}\t${item.name}`).join('\n'));
})();
