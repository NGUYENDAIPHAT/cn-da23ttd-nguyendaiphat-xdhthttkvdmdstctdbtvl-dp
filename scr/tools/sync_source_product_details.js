const fs = require('fs');
const path = require('path');
const projectRoot = path.resolve(__dirname, '..');
const manifestPath = path.join(projectRoot, 'product_import_manifest.csv');

function parseCsv(text) {
  text = text.replace(/^\uFEFF/, '');
  const rows=[]; let row=[]; let field=''; let quoted=false;
  for(let i=0;i<text.length;i++){
    const ch=text[i];
    if(ch==='\"'&&quoted&&text[i+1]==='\"'){field+='\"';i++;}
    else if(ch==='\"'){quoted=!quoted;}
    else if(ch===','&&!quoted){row.push(field);field='';}
    else if((ch==='\\n'||ch==='\\r')&&!quoted){
      if(ch==='\\r'&&text[i+1]==='\\n')i++;
      row.push(field);field='';
      if(row.some(v=>v!==''))rows.push(row);row=[];
    }else field+=ch;
  }
  if(field!==''||row.length){row.push(field);if(row.some(v=>v!==''))rows.push(row);}
  return rows;
}

function stripTags(html) {
  return html
    .replace(/<script[\s\S]*?<\/script>/gi,' ')
    .replace(/<style[\s\S]*?<\/style>/gi,' ')
    .replace(/<[^>]+>/g,' ')
    .replace(/&nbsp;/gi,' ')
    .replace(/&amp;/gi,'&')
    .replace(/&quot;/gi,'"')
    .replace(/&#039;|&apos;/gi,"'")
    .replace(/&#(\d+);/g,(_,n)=>String.fromCharCode(Number(n)))
    .replace(/&#x([\da-f]+);/gi,(_,n)=>String.fromCharCode(parseInt(n,16)))
    .replace(/\s+/g,' ')
    .trim();
}

function extractJsonLd(html) {
  const found=[];
  for(const m of html.matchAll(/<script[^>]+type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)){
    try{
      const parsed=JSON.parse(m[1].replace(/<!--|-->/g,'').trim());
      found.push(parsed);
    }catch{}
  }
  return found;
}

function findObjects(value,predicate,found=[]){
  if(!value||typeof value!=='object')return found;
  if(predicate(value))found.push(value);
  for(const key of Object.keys(value))findObjects(value[key],predicate,found);
  return found;
}

function extractTab(html, id) {
  const re=new RegExp(`<div[^>]+id=["']${id}["'][^>]*>([\\s\\S]*?)<\\/div>`,`i`);
  const match=html.match(re);
  return match ? stripTags(match[1]) : '';
}

function extractTabFromHeading(html, headingText) {
  const re=new RegExp(`id=["']tab-${headingText}["'][^>]*>([\\s\\S]*?)<\\/div>`,`i`);
  const match=html.match(re);
  return match ? stripTags(match[1]) : '';
}

function sleep(ms){return new Promise(resolve=>setTimeout(resolve,ms));}

(async()=>{
  const lines=fs.readFileSync(manifestPath,'utf8').replace(/^\uFEFF/,'').split(/\r?\n/).filter(Boolean);
  const headers=lines.shift().split(',').map(value=>value.trim());
  if(!headers.length){throw new Error('Manifest không có dữ liệu');}
  const rows=lines.map(line=>{
    const values=line.split(',');
    return Object.fromEntries(headers.map((header,index)=>[header,(values[index]||'').trim()]));
  });
  const details=[];
  let missing=0;

  for(let i=0;i<rows.length;i++){
    const row=rows[i];
    const sourceUrl=row['URL sản phẩm nguồn'];
    let record={stt:i+1,code:row['Mã sản phẩm'],name:row['Tên sản phẩm'],sourceUrl,shortDescription:'',description:'',ingredients:'',weight:'',packaging:'',expiry:'',usage:'',storage:'',manufacturer:'',certifications:'',category:row['Danh mục'],status:'instock',errors:''};
    try{
      const response=await fetch(sourceUrl,{headers:{'user-agent':'Mozilla/5.0 (compatible; VinhLongStoreDetails/1.0)'}});
      if(!response.ok)throw new Error(`HTTP ${response.status}`);
      const html=await response.text();
      const ld=extractJsonLd(html);
      const products=findObjects(ld,v=>v['@type']==='Product'||(Array.isArray(v['@type'])&&v['@type'].includes('Product')));
      const product=products[0]||{};
      record.description=typeof product.description==='string'?stripTags(product.description):'';

      const shortMatch=html.match(/<div[^>]+class=["'][^"']*woocommerce-product-details__short-description[^"']*["'][^>]*>([\s\S]*?)<\/div>/i);
      record.shortDescription=shortMatch?stripTags(shortMatch[1]):record.description.slice(0,260);

      record.ingredients=extractTabFromHeading(html,'ingredients')||extractTab(html,'tab-description')&&'';
      record.weight=extractTab(html,'tab-additional_information');

      const contentMatch=html.match(/<div[^>]+class=["'][^"']*(?:woocommerce-Tabs-panel|woocommerce-tabs)[^"']*["'][^>]*>([\s\S]*?)<\/div>/i);
      if(!record.description&&contentMatch)record.description=stripTags(contentMatch[1]);

      if(/outofstock|hết hàng|hết/i.test(html))record.status='outofstock';
      if(!record.description&&!record.shortDescription){missing++;record.errors='Không tìm thấy mô tả nguồn';}
    }catch(error){
      record.errors=error.message;
      missing++;
    }
    details.push(record);
    console.log(`[${i+1}/122] ${record.name||row['Tên sản phẩm']} - ${record.errors||'OK'}`);
    await sleep(100);
  }
  fs.writeFileSync(path.join(projectRoot,'product_source_details.json'),JSON.stringify(details,null,2),'utf8');
  console.log(`Done ${details.length}, missing descriptions ${missing}`);
})();
