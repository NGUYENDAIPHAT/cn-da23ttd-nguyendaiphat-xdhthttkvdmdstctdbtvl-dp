const fs = require('fs');

(async () => {
  const output = [];
  for (let page = 1; page <= 11; page++) {
    const url = 'https://dacsanvinhlong.vn/shop/' + (page === 1 ? '' : `page/${page}/`);
    const html = await (await fetch(url)).text();
    const blocks = [...html.matchAll(/<div class="product-small[\s\S]*?<div class="price-wrapper">/gi)].map(match => match[0]);
    for (const block of blocks) {
      const linkMatch = block.match(/<a href="(https:\/\/dacsanvinhlong\.vn\/product\/[^"]+)"/i);
      const nameMatch = block.match(/<img[^>]+alt="([^"]+)"[^>]+(?:src|data-src)="([^"]+)"/i)
        || block.match(/<img[^>]+(?:src|data-src)="([^"]+)"[^>]+alt="([^"]+)"/i);
      if (!linkMatch || !nameMatch) continue;
      let name, image;
      if (nameMatch[1].includes('http')) {
        image = nameMatch[1];
        name = nameMatch[2];
      } else {
        name = nameMatch[1];
        image = nameMatch[2];
      }
      if (!output.some(item => item.url === linkMatch[1])) {
        output.push({ name:name.trim(), image:image, url:linkMatch[1] });
      }
    }
  }
  fs.writeFileSync('C:/xampp/htdocs/dacsanvinhlong/tools/products-full-source.json', JSON.stringify(output,null,2));
  console.log(`Catalog entries: ${output.length}`);
})();
