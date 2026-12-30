const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const sharp = require('sharp');

const dir = 'C:/xampp/htdocs/dacsanvinhlong/assets/images/products';
const items = [
  { slug:'kho-tom-ca-mau', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fc/Dried_Shrimp.jpg/1280px-Dried_Shrimp.jpg' },
  { slug:'quyt-hong-lai-vung', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/ae/Quyt_Hong_Lai_Vung.jpg/1280px-Quyt_Hong_Lai_Vung.jpg' },
  { slug:'nuoc-mang-cau', url:'https://upload.wikimedia.org/wikipedia/commons/7/72/Sucus_Annona_muricata.jpg' },
  { slug:'mut-dua-non', url:'https://upload.wikimedia.org/wikipedia/commons/d/db/Coconut_jam_from_Philippines.jpg' },
  { slug:'sua-dua-lon', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/bb/Coconut_milk_from_can01.JPG/1280px-Coconut_milk_from_can01.JPG' },
  { slug:'com-dua-say', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/4d/Desicated_coconut_chips_flakes_fancy_shredC.jpg/1280px-Desicated_coconut_chips_flakes_fancy_shredC.jpg' },
  { slug:'dua-kho-lat', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/48/Toasted_coconut_flakes_%281%29.jpg/1280px-Toasted_coconut_flakes_%281%29.jpg' },
  { slug:'dua-xiem-xanh', url:'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5c/Coconut_Drink%2C_Pangandaran.JPG/1280px-Coconut_Drink%2C_Pangandaran.JPG' }
];

function mysql(sql) {
  execFileSync('C:/xampp/mysql/bin/mysql.exe',
    ['--default-character-set=utf8mb4','-u','root','-N','-B','dac_san_vinh_long','-e',sql],
    { encoding:'utf8' });
}

(async () => {
  const report = [];
  for (const item of items) {
    try {
      const response = await fetch(item.url);
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const input = Buffer.from(await response.arrayBuffer());
      const destination = path.join(dir, `${item.slug}.jpg`);
      await sharp(input).resize(1000,1000,{fit:'contain',background:'#f8f5ea',withoutEnlargement:false})
        .flatten({background:'#f8f5ea'}).jpeg({quality:88,mozjpeg:true}).toFile(destination);
      const imageUrl = `assets/images/products/${item.slug}.jpg`;
      mysql(`UPDATE product_images SET is_primary=0 WHERE product_id=(SELECT id FROM products WHERE slug='${item.slug}')`);
      mysql(`DELETE FROM product_images WHERE product_id=(SELECT id FROM products WHERE slug='${item.slug}') AND is_primary=0`);
      mysql(`INSERT INTO product_images(product_id,image_url,is_primary,sort_order) SELECT id,'${imageUrl}',1,1 FROM products WHERE slug='${item.slug}'`);
      report.push({ ...item,status:'downloaded',imageUrl });
    } catch (error) {
      report.push({ ...item,status:'failed',error:error.message });
    }
  }
  fs.writeFileSync('C:/xampp/htdocs/dacsanvinhlong/tools/visible-eight-image-report.json', JSON.stringify(report,null,2));
  console.log(JSON.stringify(report,null,2));
})();
