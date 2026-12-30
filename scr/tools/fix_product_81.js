const fs = require('fs');

(async () => {
  const url = 'https://dacsanvinhlong.vn/product/nuoc-mam-gia-an-30n-195l/';
  const response = await fetch(url);
  const html = await response.text();
  let product = {};
  for (const match of html.matchAll(/<script[^>]+type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)) {
    try {
      const parsed = JSON.parse(match[1].replace(/<!--|-->/g, '').trim());
      const walk = value => {
        if (!value || typeof value !== 'object') return;
        if (value['@type'] === 'Product') product = value;
        Object.values(value).forEach(walk);
      };
      walk(parsed);
    } catch {}
  }
  const strip = value => (value || '')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/\s+/g, ' ')
    .trim();
  const file = 'C:\\xampp\\htdocs\\dacsanvinhlong\\product_source_details.json';
  const details = JSON.parse(fs.readFileSync(file, 'utf8'));
  const index = details.findIndex(item => item.stt === 81);
  if (index >= 0) {
    const description = strip(product.description);
    details[index] = {
      ...details[index],
      code: 'nuoc-mam-gia-an-30n-195l',
      name: 'Nước mắm Gia An 30N 1,95L',
      sourceUrl: url,
      shortDescription: description,
      description,
      category: 'Nước mắm',
      status: html.toLowerCase().includes('outofstock') ? 'outofstock' : 'instock',
      errors: ''
    };
  }
  fs.writeFileSync(file, JSON.stringify(details, null, 2), 'utf8');
  console.log(details[index]?.name, details[index]?.description?.slice(0, 80));
})();
