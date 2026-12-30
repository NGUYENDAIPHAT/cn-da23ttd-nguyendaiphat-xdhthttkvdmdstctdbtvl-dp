document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-add-cart]');
  if (!button) return;
  const form = new FormData();
  form.append('action','add');
  form.append('product_id',button.dataset.addCart);
  form.append('quantity','1');
  const response = await fetch('api/cart.php',{method:'POST',body:form});
  const data = await response.json();
  if (data.success) {
    document.querySelectorAll('.cart-link b').forEach(el => el.textContent=data.count);
    showToast(data.message);
  } else if (data.login_required) {
    if (window.confirm(data.message + '\n\nChuyển đến trang đăng nhập?')) {
      window.location.href='login.php?redirect=products.php';
    }
  } else {
    showToast(data.message || 'Không thể thêm sản phẩm vào giỏ hàng');
  }
});
function showToast(message){
  const toast=document.getElementById('toast');
  if(!toast)return;
  const item=document.createElement('div');item.className='toast-item';item.textContent=message;
  toast.appendChild(item);setTimeout(()=>item.remove(),2600);
}

(() => {
  const header=document.querySelector('.site-header');
  const spacer=document.querySelector('.site-header-spacer');
  if(!header||!spacer)return;

  const updateSpacer=()=>{
    const height=header.getBoundingClientRect().height;
    if(Math.abs(height-spacer.getBoundingClientRect().height)<0.01)return;
    spacer.style.height=`${height}px`;
  };

  updateSpacer();
  if('ResizeObserver' in window){
    const headerObserver=new ResizeObserver(updateSpacer);
    headerObserver.observe(header);
  }else{
    window.addEventListener('resize',updateSpacer,{passive:true});
  }
})();

(() => {
  const searchWrap=document.querySelector('.header-search-wrap');
  const searchForm=searchWrap?.querySelector('.header-search');
  const searchInput=searchForm?.querySelector('#header-search-input');
  const suggestions=searchWrap?.querySelector('#header-search-suggestions');
  if(!searchWrap||!searchForm||!searchInput||!suggestions)return;

  let debounceTimer;
  let activeRequest;

  const hideSuggestions=()=>{
    suggestions.hidden=true;
    suggestions.replaceChildren();
    searchInput.setAttribute('aria-expanded','false');
  };
  const showMessage=(message)=>{
    const item=document.createElement('div');
    item.className='search-suggestions-message';
    item.setAttribute('role','option');
    item.setAttribute('aria-disabled','true');
    item.textContent=message;
    suggestions.replaceChildren(item);
    suggestions.hidden=false;
    searchInput.setAttribute('aria-expanded','true');
  };
  const formatPrice=(value)=>`${Number(value).toLocaleString('vi-VN',{maximumFractionDigits:0})} ₫`;

  const renderSuggestions=(products)=>{
    suggestions.replaceChildren();
    if(products.length===0){
      showMessage('Không tìm thấy sản phẩm phù hợp');
      return;
    }

    const baseUrl=searchForm.dataset.baseUrl||'.';
    products.forEach((product)=>{
      const link=document.createElement('a');
      link.className='search-suggestion';
      link.setAttribute('role','option');
      link.href=`${baseUrl}/product-detail.php?id=${encodeURIComponent(product.id)}`;

      const imageBox=document.createElement('span');
      imageBox.className='search-suggestion-image';
      if(product.image_url){
        const image=document.createElement('img');
        image.src=product.image_url.startsWith('/')
          ? product.image_url
          : `${baseUrl}/${product.image_url.replace(/^\/+/, '')}`;
        image.alt='';
        image.loading='lazy';
        imageBox.appendChild(image);
      }else{
        const imageIcon=document.createElement('i');
        imageIcon.className='fa-solid fa-image';
        imageIcon.setAttribute('aria-hidden','true');
        imageBox.appendChild(imageIcon);
      }

      const details=document.createElement('span');
      details.className='search-suggestion-info';
      const name=document.createElement('span');
      name.className='search-suggestion-name';
      name.textContent=product.name;
      const stock=document.createElement('span');
      stock.className='search-suggestion-stock';
      stock.textContent=Number(product.stock)>0?'Còn hàng':'Hết hàng';
      if(Number(product.stock)<=0)stock.classList.add('is-out');
      details.append(name,stock);

      const prices=document.createElement('span');
      prices.className='search-suggestion-prices';
      const currentPrice=document.createElement('strong');
      currentPrice.textContent=formatPrice(product.current_price);
      prices.appendChild(currentPrice);
      if(product.sale_price!==null&&Number(product.sale_price)<Number(product.price)){
        const originalPrice=document.createElement('del');
        originalPrice.textContent=formatPrice(product.price);
        prices.appendChild(originalPrice);
      }

      link.append(imageBox,details,prices);
      suggestions.appendChild(link);
    });
    suggestions.hidden=false;
    searchInput.setAttribute('aria-expanded','true');
  };

  searchInput.addEventListener('input',()=>{
    window.clearTimeout(debounceTimer);
    activeRequest?.abort();
    const query=searchInput.value.trim();
    if(query.length===0){
      hideSuggestions();
      return;
    }

    debounceTimer=window.setTimeout(async()=>{
      const request=new AbortController();
      activeRequest=request;
      const endpoint=new URL(searchForm.dataset.suggestionsUrl,document.baseURI);
      endpoint.searchParams.set('q',query);
      try{
        const response=await fetch(endpoint,{headers:{Accept:'application/json'},signal:request.signal});
        if(!response.ok)throw new Error(`Search request failed with status ${response.status}`);
        const result=await response.json();
        if(!Array.isArray(result.products))throw new Error('Search response did not contain product results');
        if(searchInput.value.trim()!==query)return;
        renderSuggestions(result.products);
      }catch(error){
        if(error.name==='AbortError')return;
        console.error('Unable to load product search suggestions:',error);
        if(searchInput.value.trim()===query)showMessage('Không thể tải gợi ý tìm kiếm. Vui lòng thử lại.');
      }
    },300);
  });

  searchInput.addEventListener('keydown',(event)=>{
    if(event.key==='Escape')hideSuggestions();
  });
  document.addEventListener('click',(event)=>{
    if(!searchWrap.contains(event.target))hideSuggestions();
  });
})();

const mobile=document.querySelector('.mobile-toggle');
if(mobile){
  const nav=document.querySelector('.nav-links');
  mobile.addEventListener('click',()=>{
    const open=nav?.classList.toggle('open');
    mobile.setAttribute('aria-expanded',open?'true':'false');
  });
  document.addEventListener('click',(event)=>{
    if(window.innerWidth>767||!nav?.classList.contains('open'))return;
    if(!event.target.closest('.nav-shell')) {
      nav.classList.remove('open');
      mobile.setAttribute('aria-expanded','false');
    }
  });
  nav?.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{
    nav.classList.remove('open');
    mobile.setAttribute('aria-expanded','false');
  }));
}

const categoryDropdown=document.querySelector('.category-dropdown');
const categoryToggle=categoryDropdown?.querySelector('.nav-dropdown-toggle');
categoryToggle?.addEventListener('click',(event)=>{
  event.preventDefault();
  if(window.innerWidth<=767){
    const open=categoryDropdown.classList.toggle('is-open');
    categoryToggle.setAttribute('aria-expanded',open?'true':'false');
  }
});

document.querySelectorAll('[data-product-section] .product-card-compact').forEach((card)=>{
  card.addEventListener('click',(event)=>{
    if(event.target.closest('a,button'))return;
    const detailLink=card.querySelector('.image-wrap a')||card.querySelector('.product-name');
    if(detailLink)window.location.href=detailLink.href;
  });
});

const revealSections=[...document.querySelectorAll('[data-product-section]')];
if('IntersectionObserver' in window){
  const revealObserver=new IntersectionObserver((entries,observer)=>{
    entries.forEach(entry=>{
      if(entry.isIntersecting){
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  },{threshold:0.08});
  revealSections.forEach(section=>revealObserver.observe(section));
}else{
  revealSections.forEach(section=>section.classList.add('is-visible'));
}

const heroSlider=document.querySelector('[data-hero-slider]');
if(heroSlider){
  const slides=[...heroSlider.querySelectorAll('[data-hero-slide]')];
  const dots=[...heroSlider.querySelectorAll('.hero-slider-dot')];
  const previous=heroSlider.querySelector('.hero-slider-prev');
  const next=heroSlider.querySelector('.hero-slider-next');
  const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let activeIndex=slides.findIndex(slide=>slide.classList.contains('is-active'));
  let autoplayTimer;

  const stopAutoplay=()=>window.clearInterval(autoplayTimer);
  const startAutoplay=()=>{
    stopAutoplay();
    if(reducedMotion||slides.length<2||heroSlider.matches(':hover')||heroSlider.contains(document.activeElement))return;
    autoplayTimer=window.setInterval(()=>showSlide(activeIndex+1,false),6000);
  };
  const showSlide=(index,restart=true)=>{
    activeIndex=(index+slides.length)%slides.length;
    slides.forEach((slide,i)=>{
      const active=i===activeIndex;
      slide.classList.toggle('is-active',active);
      slide.setAttribute('aria-hidden',String(!active));
    });
    dots.forEach((dot,i)=>{
      const active=i===activeIndex;
      dot.classList.toggle('is-active',active);
      dot.setAttribute('aria-pressed',String(active));
    });
    if(restart)startAutoplay();
  };

  previous?.addEventListener('click',()=>showSlide(activeIndex-1));
  next?.addEventListener('click',()=>showSlide(activeIndex+1));
  dots.forEach((dot,index)=>dot.addEventListener('click',()=>showSlide(index)));
  heroSlider.addEventListener('mouseenter',stopAutoplay);
  heroSlider.addEventListener('mouseleave',startAutoplay);
  heroSlider.addEventListener('focusin',stopAutoplay);
  heroSlider.addEventListener('focusout',event=>{
    if(!heroSlider.contains(event.relatedTarget))startAutoplay();
  });
  document.addEventListener('visibilitychange',()=>{
    if(document.hidden)stopAutoplay();
    else startAutoplay();
  });
  startAutoplay();
}
