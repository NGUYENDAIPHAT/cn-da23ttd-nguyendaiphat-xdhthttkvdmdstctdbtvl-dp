const url = 'https://dacsanvinhlong.vn/product/banh-quy-khoai-lang-nhat-ngoc-200g/';

(async () => {
  const response = await fetch(url);
  const html = await response.text();
  const jsonLd = [...html.matchAll(/<script[^>]+type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)].map(match => match[1]);
  const ogImage = html.match(/<meta[^>]+property=["']og:image["'][^>]+>/i)?.[0] || '';
  const price = html.match(/<p class=["'][^"']*price[^"']*["'][\s\S]*?<\/p>/i)?.[0] || '';
  console.log(jsonLd.join('\n---\n').slice(0, 5000));
  console.log('\n---PRICE---\n' + price.slice(0, 2500));
  console.log('\n---OG---\n' + ogImage);
})();
