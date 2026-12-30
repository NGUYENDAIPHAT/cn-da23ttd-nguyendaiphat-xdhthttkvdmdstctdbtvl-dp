const qs = ['dried shrimp','tangerine Lai Vung','soursop juice','coconut jam','coconut milk can','dried coconut flakes','green coconut','Annona muricata juice'];
(async () => {
  for (const q of qs) {
    const p = new URLSearchParams({
      action:'query',generator:'search',gsrsearch:q,gsrnamespace:'6',
      gsrlimit:'5',prop:'imageinfo',iiprop:'url|extmetadata',
      iiurlwidth:'1200',format:'json',origin:'*'
    });
    const d = await (await fetch('https://commons.wikimedia.org/w/api.php?' + p)).json();
    console.log('\n'+q);
    for (const x of Object.values(d.query?.pages || {})) {
      const i = x.imageinfo?.[0] || {};
      const e = i.extmetadata || {};
      console.log(x.title,'|',e.LicenseShortName?.value,'|',i.thumburl || i.url);
    }
  }
})();
