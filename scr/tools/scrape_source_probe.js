const base = 'https://dacsanvinhlong.vn';

async function get(url) {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`${response.status} ${url}`);
  return response.text();
}

(async () => {
  const pages = [];
  for (let page = 1; page <= 14; page++) {
    const url = page === 1 ? `${base}/shop/` : `${base}/shop/page/${page}/`;
    try {
      const html = await get(url);
      const links = [...html.matchAll(/<a[^>]+href=["']([^"']*\/product\/[^"']+)["'][^>]*>/g)]
        .map(match => match[1])
        .filter((value, index, values) => values.indexOf(value) === index);
      pages.push({ page, url, status: 200, products: links.length, links: links.slice(0, 3) });
    } catch (error) {
      pages.push({ page, url, error: error.message });
    }
  }
  console.log(JSON.stringify(pages, null, 2));
})();
