const fs = require('fs');

(async () => {
  const output = [];
  for (let page = 1; page <= 11; page++) {
    const url = 'https://dacsanvinhlong.vn/shop/' + (page === 1 ? '' : `page/${page}/`);
    const html = await (await fetch(url)).text();
    if (page === 1) fs.writeFileSync('C:/xampp/htdocs/dacsanvinhlong/tools/shop-page.html', html);
    const names = [...html.matchAll(/<p class="name product-title woocommerce-loop-product__title"><a[^>]*>([\s\S]*?)<\/a><\/p>/gi)]
      .map(match => match[1].replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').trim());
    const images = [...html.matchAll(/<div class="box-image"[\s\S]*?<img[^>]+(?:src)=["']([^"']+)["'][^>]+alt=["']([^"']+)["']/gi)];
    for (const match of images) {
      const image = match[1];
      const name = match[2].replace(/&nbsp;/g, ' ').trim();
      if (names.includes(name) && !output.some(item => item.name === name)) output.push({ name, image });
    }
  }
  fs.writeFileSync(
    'C:/xampp/htdocs/dacsanvinhlong/tools/products-source.json',
    JSON.stringify(output, null, 2)
  );
  console.log(`Collected ${output.length} products`);
})();
