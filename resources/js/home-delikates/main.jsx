import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../../css/home-delikates-extras.css';

const base = '/denisnch1';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const money = (minor) => new Intl.NumberFormat('uk-UA', { style: 'currency', currency: 'UAH', maximumFractionDigits: 0 }).format(minor / 100);

async function request(path, options = {}) {
    const response = await fetch(`${base}${path}`, {
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, ...(options.headers || {}) },
        ...options,
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validation = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
        throw new Error(validation || payload.message || 'Не вдалося виконати запит.');
    }
    return payload;
}

function App() {
    const [data, setData] = useState({ brand: {}, categories: [], attributes: [], products: [] });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [category, setCategory] = useState('');
    const [search, setSearch] = useState('');
    const [sort, setSort] = useState('featured');
    const [options, setOptions] = useState([]);
    const [selected, setSelected] = useState(null);
    const [cartOpen, setCartOpen] = useState(false);
    const [checkoutOpen, setCheckoutOpen] = useState(false);
    const [callbackOpen, setCallbackOpen] = useState(false);
    const [b2bOpen, setB2bOpen] = useState(false);
    const [cart, setCart] = useState(() => JSON.parse(localStorage.getItem('hd-cart') || '[]'));

    useEffect(() => {
        request('/api/catalog')
            .then(setData)
            .catch((e) => setError(e.message))
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => localStorage.setItem('hd-cart', JSON.stringify(cart)), [cart]);

    const products = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase('uk');
        const filtered = data.products.filter((product) => {
            if (category && product.category?.slug !== category) return false;
            if (needle && !`${product.name} ${product.short_description}`.toLocaleLowerCase('uk').includes(needle)) return false;
            if (options.length && !options.every((id) => product.options.some((option) => option.id === id))) return false;
            return true;
        });
        return filtered.sort((a, b) => {
            const ap = Math.min(...a.variants.map((v) => v.retail_price_minor));
            const bp = Math.min(...b.variants.map((v) => v.retail_price_minor));
            if (sort === 'price-asc') return ap - bp;
            if (sort === 'price-desc') return bp - ap;
            if (sort === 'name') return a.name.localeCompare(b.name, 'uk');
            return Number(b.is_featured) - Number(a.is_featured);
        });
    }, [data.products, category, search, options, sort]);

    const cartLines = useMemo(() => cart.map((line) => {
        const product = data.products.find((item) => item.id === line.productId);
        const variant = product?.variants.find((item) => item.id === line.variantId);
        return product && variant ? { ...line, product, variant } : null;
    }).filter(Boolean), [cart, data.products]);
    const cartCount = cartLines.reduce((sum, line) => sum + line.quantity, 0);
    const total = cartLines.reduce((sum, line) => sum + line.variant.retail_price_minor * line.quantity, 0);

    function addToCart(product, variantId, quantity = 1) {
        setCart((current) => {
            const existing = current.find((line) => line.variantId === variantId);
            return existing
                ? current.map((line) => line.variantId === variantId ? { ...line, quantity: Math.min(100, line.quantity + quantity) } : line)
                : [...current, { productId: product.id, variantId, quantity }];
        });
        setSelected(null);
        setCartOpen(true);
    }

    function updateQuantity(variantId, quantity) {
        setCart((current) => quantity <= 0 ? current.filter((line) => line.variantId !== variantId) : current.map((line) => line.variantId === variantId ? { ...line, quantity } : line));
    }

    return <div className="shop-shell">
        <Announcement />
        <Header cartCount={cartCount} onCart={() => setCartOpen(true)} onB2b={() => setB2bOpen(true)} />
        <main>
            <Hero onCatalog={() => document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth' })} onB2b={() => setB2bOpen(true)} />
            <TrustStrip />
            <CategoryRail categories={data.categories} active={category} onChange={setCategory} />
            <section className="catalog-section" id="catalog">
                <div className="section-heading">
                    <div><span className="eyebrow">Каталог</span><h2>Смак, який пам’ятаєш</h2><p>Натуральні крафтові вироби малими партіями.</p></div>
                    <div className="catalog-tools"><label className="search-box"><span>⌕</span><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Знайти делікатес" /></label><select value={sort} onChange={(e) => setSort(e.target.value)}><option value="featured">Спочатку рекомендовані</option><option value="price-asc">Від дешевших</option><option value="price-desc">Від дорожчих</option><option value="name">За назвою</option></select></div>
                </div>
                <div className="catalog-layout">
                    <FilterPanel attributes={data.attributes} options={options} setOptions={setOptions} clear={() => { setOptions([]); setCategory(''); setSearch(''); }} />
                    <div><div className="result-count">Знайдено: {products.length}</div>{loading ? <Loader /> : error ? <div className="error-box">{error}</div> : products.length ? <div className="product-grid">{products.map((product) => <ProductCard key={product.id} product={product} onOpen={setSelected} onAdd={addToCart} />)}</div> : <div className="empty-state"><strong>Нічого не знайшлося</strong><p>Спробуйте прибрати частину фільтрів.</p></div>}</div>
                </div>
            </section>
            <Story />
            <Delivery />
            <B2bBanner onOpen={() => setB2bOpen(true)} />
            <Faq />
        </main>
        <Footer />
        <button className="callback-fab" onClick={() => setCallbackOpen(true)} aria-label="Відкрити форму зворотного дзвінка"><span>☎</span> Передзвоніть мені</button>
        {selected && <ProductModal product={selected} onClose={() => setSelected(null)} onAdd={addToCart} />}
        <CartDrawer open={cartOpen} lines={cartLines} total={total} onClose={() => setCartOpen(false)} updateQuantity={updateQuantity} onCheckout={() => { setCartOpen(false); setCheckoutOpen(true); }} />
        {checkoutOpen && <Checkout lines={cartLines} total={total} onClose={() => setCheckoutOpen(false)} onSuccess={() => { setCart([]); setCheckoutOpen(false); }} />}
        {b2bOpen && <B2bModal onClose={() => setB2bOpen(false)} />}
        {callbackOpen && <CallbackModal onClose={() => setCallbackOpen(false)} />}
    </div>;
}

function Announcement() { return <div className="announcement">Безкоштовна консультація менеджера · Доставка Новою поштою по Україні</div>; }
function Header({ cartCount, onCart, onB2b }) {
    return <header className="site-header"><a className="brand" href={base}><img src="/images/home-delikates-logo.png" alt="Логотип Вкусный узелёк" /><span><b>Вкусный узелёк</b><small>Домашні делікатеси</small></span></a><nav><a href="#catalog">Продукція</a><a href="#about">Про нас</a><a href="#delivery">Доставка</a><button className="link-button" onClick={onB2b}>B2B</button></nav><div className="header-actions"><a className="phone" href="tel:+3805013870">+38 050 138 70</a><button className="cart-button" onClick={onCart} aria-label={`Кошик, товарів: ${cartCount}`}>Кошик <span>{cartCount}</span></button></div></header>;
}
function Hero({ onCatalog, onB2b }) { return <section className="hero"><div className="hero-copy"><span className="eyebrow light">Від виробника · з 2007 року</span><h1>Справжній смак<br /><em>домашніх</em> делікатесів</h1><p>Крафтові ковбаси та копченості з натурального м’яса. Готуємо малими партіями, пакуємо з турботою, доставляємо по Україні.</p><div className="hero-actions"><button className="primary light-button" onClick={onCatalog}>Обрати смак</button><button className="ghost" onClick={onB2b}>Для ресторанів і магазинів</button></div><div className="hero-metrics"><div><b>17+</b><span>років досвіду</span></div><div><b>100%</b><span>натуральне м’ясо</span></div><div><b>24–48 год</b><span>на відправлення</span></div></div></div><div className="hero-visual"><div className="meat-board"><div className="sausage s1"/><div className="sausage s2"/><div className="sausage s3"/><div className="herb h1">✦</div><div className="herb h2">⌁</div><span className="seal">Власне<br/>виробництво</span></div></div></section>; }
function TrustStrip() { return <section className="trust-strip"><div><span>♨</span><b>Натуральне копчення</b><small>На трісці фруктових порід</small></div><div><span>✦</span><b>Свіжі партії</b><small>Без тривалого складування</small></div><div><span>▣</span><b>Надійне пакування</b><small>Зберігаємо смак у дорозі</small></div><div><span>◇</span><b>Відправка по Україні</b><small>Новою поштою</small></div></section>; }
function CategoryRail({ categories, active, onChange }) { return <section className="category-section"><div className="section-heading compact"><div><span className="eyebrow">Обирайте своє</span><h2>Категорії продукції</h2></div><button className="text-action" onClick={() => onChange('')}>Дивитися все →</button></div><div className="category-rail"><button className={!active ? 'active' : ''} onClick={() => onChange('')}><span>✦</span><b>Уся продукція</b><small>Весь каталог</small></button>{categories.map((item, index) => <button key={item.id} className={active === item.slug ? 'active' : ''} onClick={() => { onChange(item.slug); document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth' }); }}><span>{['◉','♨','◒','◎','◈','□'][index % 6]}</span><b>{item.name}</b><small>{item.products_count} позицій</small></button>)}</div></section>; }
function FilterPanel({ attributes, options, setOptions, clear }) { return <aside className="filter-panel"><div className="filter-title"><b>Фільтри</b><button onClick={clear}>Очистити</button></div>{attributes.map((attribute) => <fieldset key={attribute.id}><legend>{attribute.name}</legend>{attribute.options.map((option) => <label key={option.id}><input type="checkbox" checked={options.includes(option.id)} onChange={() => setOptions((current) => current.includes(option.id) ? current.filter((id) => id !== option.id) : [...current, option.id])}/><span>{option.name}</span></label>)}</fieldset>)}</aside>; }
function ProductVisual({ product, small = false }) { const image = product.images?.[0]; return image ? <img className="product-image" src={image.url} alt={image.alt_text} /> : <div className={`product-visual tone-${product.visual_tone} ${small ? 'small' : ''}`}><div className="cut c1"/><div className="cut c2"/><div className="grain">✦</div><span>ДЕМО</span></div>; }
function ProductCard({ product, onOpen, onAdd }) { const variant = product.variants[0]; return <article className="product-card"><button className="product-image-button" onClick={() => onOpen(product)}><ProductVisual product={product}/>{product.is_featured && <span className="badge">Рекомендуємо</span>}</button><div className="product-card-body"><span className="category-name">{product.category?.name}</span><h3><button onClick={() => onOpen(product)}>{product.name}</button></h3><p>{product.short_description}</p><div className="product-meta"><span>{variant?.label}</span>{variant?.weight_grams && <span>{money(Math.round(variant.retail_price_minor / variant.weight_grams * 1000))} / кг</span>}</div><div className="product-buy"><div><small>від</small><strong>{variant ? money(variant.retail_price_minor) : '—'}</strong></div><button disabled={!variant} onClick={() => variant && onAdd(product, variant.id)}>До кошика</button></div></div></article>; }
function ProductModal({ product, onClose, onAdd }) { const [variantId, setVariantId] = useState(product.variants[0]?.id); const variant = product.variants.find((v) => v.id === variantId); return <Modal onClose={onClose} className="product-modal"><div className="modal-product-grid"><ProductVisual product={product}/><div className="modal-product-copy"><span className="category-name">{product.category?.name}</span><h2>{product.name}</h2><p>{product.description}</p>{product.composition && <div className="info-line"><b>Склад</b><span>{product.composition}</span></div>}{product.storage_conditions && <div className="info-line"><b>Зберігання</b><span>{product.storage_conditions}</span></div>}<label className="variant-select">Вага / упаковка<select value={variantId} onChange={(e) => setVariantId(Number(e.target.value))}>{product.variants.map((v) => <option key={v.id} value={v.id}>{v.label} — {money(v.retail_price_minor)}</option>)}</select></label><button className="primary full" onClick={() => onAdd(product, variantId)}>Додати до кошика · {variant ? money(variant.retail_price_minor) : ''}</button></div></div></Modal>; }
function CartDrawer({ open, lines, total, onClose, updateQuantity, onCheckout }) { return <><div className={`drawer-backdrop ${open ? 'open' : ''}`} onClick={onClose}/><aside className={`cart-drawer ${open ? 'open' : ''}`} aria-hidden={!open}><div className="drawer-head"><div><span className="eyebrow">Ваше замовлення</span><h2>Кошик</h2></div><button className="close" onClick={onClose}>×</button></div><div className="cart-lines">{lines.length ? lines.map((line) => <div className="cart-line" key={line.variant.id}><ProductVisual product={line.product} small/><div><b>{line.product.name}</b><span>{line.variant.label}</span><div className="quantity"><button onClick={() => updateQuantity(line.variant.id, line.quantity - 1)}>−</button><span>{line.quantity}</span><button onClick={() => updateQuantity(line.variant.id, line.quantity + 1)}>+</button></div></div><strong>{money(line.variant.retail_price_minor * line.quantity)}</strong></div>) : <div className="empty-state"><strong>Кошик порожній</strong><p>Тут ще пахне тільки димом.</p></div>}</div>{lines.length > 0 && <div className="cart-footer"><div><span>Разом</span><strong>{money(total)}</strong></div><small>Вартість доставки менеджер підтвердить окремо.</small><button className="primary full" onClick={onCheckout}>Оформити замовлення</button></div>}</aside></>; }
function Checkout({ lines, total, onClose, onSuccess }) {
    const [form, setForm] = useState({ customer_name:'', phone:'', email:'', city:'', warehouse:'', comment:'', communication_channel:'telegram', communication_recipient:'' });
    const [status, setStatus] = useState({ busy:false, error:'', success:'' });
    const contactLabel = form.communication_channel === 'email' ? 'Email для повідомлень' : form.communication_channel === 'telegram' ? 'Telegram username або телефон' : 'Номер для повідомлень';
    const submit = async (e) => { e.preventDefault(); setStatus({busy:true,error:'',success:''}); try { const result = await request('/api/orders', { method:'POST', body:JSON.stringify({...form,items:lines.map((line)=>({variant_id:line.variant.id,quantity:line.quantity}))}) }); setStatus({busy:false,error:'',success:`${result.message} Номер: ${result.order.public_id.slice(0,8)}.`}); setTimeout(onSuccess, 2500); } catch (err) { setStatus({busy:false,error:err.message,success:''}); } };
    return <Modal onClose={onClose}><form className="checkout-form" onSubmit={submit}><span className="eyebrow">Оформлення</span><h2>Куди доставити смак?</h2><div className="form-grid"><Field label="Ім’я" name="customer_name" form={form} setForm={setForm} required/><Field label="Телефон" name="phone" form={form} setForm={setForm} required/><Field label="Email" name="email" type="email" form={form} setForm={setForm}/><Field label="Місто" name="city" form={form} setForm={setForm} required/><Field label="Відділення Нової пошти" name="warehouse" form={form} setForm={setForm} required wide/><label>Як з вами зв’язатися?<select value={form.communication_channel} onChange={(e)=>setForm({...form,communication_channel:e.target.value,communication_recipient:e.target.value==='email'?form.email:['sms','whatsapp','viber'].includes(e.target.value)?form.phone:''})}>{communicationOptions.map(([value,label])=><option key={value} value={value}>{label}</option>)}</select></label><Field label={contactLabel} name="communication_recipient" type={form.communication_channel==='email'?'email':'text'} form={form} setForm={setForm} required/><Field label="Коментар" name="comment" form={form} setForm={setForm} wide textarea/></div>{form.communication_channel==='telegram'&&<p className="channel-note">Для автоматичних повідомлень у Telegram після запуску бота потрібно буде один раз натиснути «Підключити Telegram». До цього менеджер використає вказаний контакт.</p>}{status.error && <div className="error-box">{status.error}</div>}{status.success && <div className="success-box">{status.success}</div>}<div className="checkout-total"><span>До підтвердження менеджером</span><strong>{money(total)}</strong></div><button className="primary full" disabled={status.busy}>{status.busy ? 'Надсилаємо…' : 'Підтвердити замовлення'}</button><small className="fine-print">Оплата в прототипі не списується. Менеджер перевірить наявність і зв’яжеться з вами.</small></form></Modal>;
}
const communicationOptions = [['telegram','Telegram'],['whatsapp','WhatsApp'],['viber','Viber'],['sms','SMS'],['email','Email']];
function CallbackModal({ onClose }) {
    const [form,setForm]=useState({name:'',wants_call:true,callback_phone:'',communication_channel:'telegram',communication_recipient:''});
    const [status,setStatus]=useState({busy:false,error:'',success:''});
    const usesPhone=['whatsapp','viber','sms'].includes(form.communication_channel);
    const contactLabel=form.communication_channel==='email'?'Email':form.communication_channel==='telegram'?'Telegram username або телефон':'Номер телефону';
    const submit=async(e)=>{e.preventDefault();setStatus({busy:true,error:'',success:''});try{const result=await request('/api/callback-requests',{method:'POST',body:JSON.stringify({...form,callback_phone:form.wants_call?(usesPhone?form.communication_recipient:form.callback_phone):null})});setStatus({busy:false,error:'',success:result.message});}catch(err){setStatus({busy:false,error:err.message,success:''});}};
    return <Modal onClose={onClose}><form className="checkout-form callback-form" onSubmit={submit}><span className="eyebrow">Швидкий зв’язок</span><h2>Зв’язатися з вами?</h2><div className="form-grid"><Field label="Ваше ім’я та прізвище" name="name" form={form} setForm={setForm} required wide/><label>Зручний спосіб зв’язку<select value={form.communication_channel} onChange={(e)=>setForm({...form,communication_channel:e.target.value,communication_recipient:''})}>{communicationOptions.map(([value,label])=><option key={value} value={value}>{label}</option>)}</select></label><Field label={contactLabel} name="communication_recipient" type={form.communication_channel==='email'?'email':'text'} form={form} setForm={setForm} required/>{form.wants_call&&!usesPhone&&<Field label="Телефон для дзвінка" name="callback_phone" form={form} setForm={setForm} required wide/>}<label className="callback-check wide"><input type="checkbox" checked={form.wants_call} onChange={(e)=>setForm({...form,wants_call:e.target.checked})}/><span><b>Зателефонуйте мені</b><small>Зніміть позначку, якщо достатньо написати обраним способом.</small></span></label></div>{form.communication_channel==='telegram'&&<p className="channel-note">Telegram username або телефон зберігається для ручного зв’язку. Автоматичний бот потребуватиме окремого підключення.</p>}{status.error&&<div className="error-box">{status.error}</div>}{status.success&&<div className="success-box">{status.success}</div>}<button className="primary full" disabled={status.busy}>{status.busy?'Надсилаємо…':form.wants_call?'Зателефонуйте мені, будь ласка':'Напишіть мені, будь ласка'}</button></form></Modal>;
}
function B2bModal({ onClose }) { const [form,setForm]=useState({company:'',contact_name:'',phone:'',email:'',city:'',estimated_volume:'',comment:''}); const [status,setStatus]=useState({busy:false,error:'',success:''}); const submit=async(e)=>{e.preventDefault();setStatus({busy:true,error:'',success:''});try{const result=await request('/api/b2b',{method:'POST',body:JSON.stringify(form)});setStatus({busy:false,error:'',success:result.message});}catch(err){setStatus({busy:false,error:err.message,success:''});}}; return <Modal onClose={onClose}><form className="checkout-form" onSubmit={submit}><span className="eyebrow">Для бізнесу</span><h2>Станемо смачними партнерами</h2><p>Ресторани, магазини, готелі та кейтеринг — залиште контакти, і ми підготуємо пропозицію.</p><div className="form-grid"><Field label="Компанія" name="company" form={form} setForm={setForm} required/><Field label="Контактна особа" name="contact_name" form={form} setForm={setForm} required/><Field label="Телефон" name="phone" form={form} setForm={setForm} required/><Field label="Email" name="email" type="email" form={form} setForm={setForm}/><Field label="Місто" name="city" form={form} setForm={setForm} required/><Field label="Орієнтовний обсяг" name="estimated_volume" form={form} setForm={setForm}/><Field label="Що вам потрібно" name="comment" form={form} setForm={setForm} wide textarea/></div>{status.error&&<div className="error-box">{status.error}</div>}{status.success&&<div className="success-box">{status.success}</div>}<button className="primary full" disabled={status.busy}>{status.busy?'Надсилаємо…':'Обговорити співпрацю'}</button></form></Modal>; }
function Field({ label,name,form,setForm,type='text',required=false,wide=false,textarea=false }) { const Tag=textarea?'textarea':'input'; return <label className={wide?'wide':''}>{label}<Tag type={type} required={required} value={form[name]} onChange={(e)=>setForm({...form,[name]:e.target.value})}/></label>; }
function Modal({ children,onClose,className='' }) { useEffect(()=>{document.body.classList.add('modal-open'); return()=>document.body.classList.remove('modal-open');},[]); return <div className="modal-backdrop" onMouseDown={(e)=>e.target===e.currentTarget&&onClose()}><div className={`modal ${className}`}><button className="close" onClick={onClose}>×</button>{children}</div></div>; }
function Story() { return <section className="story" id="about"><div className="story-visual"><div className="smoke-ring r1"/><div className="smoke-ring r2"/><span>2007</span><small>Рік заснування</small></div><div className="story-copy"><span className="eyebrow light">Про нас</span><h2>Робимо так,<br/>як для своїх</h2><p>«Домашні Делікатеси» — офіційний інтернет-магазин виробника натуральних ковбас та копченостей. Уже багато років ми вкладаємо душу в нашу справу, щоб щодня радувати клієнтів незмінною якістю, свіжістю та справжнім домашнім смаком.</p><blockquote>Жодних компромісів із якістю — тільки чесний склад і перевірені рецепти.</blockquote></div></section>; }
function Delivery() { return <section className="delivery" id="delivery"><div><span className="eyebrow">Від виробництва до вашого столу</span><h2>Доставка без зайвого клопоту</h2></div><div className="steps"><div><span>01</span><b>Оберіть продукцію</b><p>Додайте потрібну вагу та кількість до кошика.</p></div><div><span>02</span><b>Підтвердимо замовлення</b><p>Менеджер перевірить свіжість і наявність партії.</p></div><div><span>03</span><b>Надійно запакуємо</b><p>Підготуємо делікатеси до безпечної подорожі.</p></div><div><span>04</span><b>Відправимо Новою поштою</b><p>Отримаєте номер накладної після відправлення.</p></div></div></section>; }
function B2bBanner({ onOpen }) { return <section className="b2b-banner"><div><span className="eyebrow light">HoReCa · Ритейл · Кейтеринг</span><h2>Крафтові делікатеси для вашого бізнесу</h2><p>Оптові умови, стабільні поставки та асортимент під формат вашого закладу.</p></div><button className="light-button" onClick={onOpen}>Отримати пропозицію</button></section>; }
function Faq() { const items=[['Це вже справжній магазин?','Це функціональний прототип: замовлення та заявки зберігаються, але онлайн-оплата поки не списується.'],['Як відбувається доставка?','Менеджер підтвердить наявність, умови пакування та відправлення Новою поштою.'],['Чи є оптові ціни?','Так, залиште B2B-заявку — пропозиція залежить від асортименту й обсягу.']]; return <section className="faq"><span className="eyebrow">Важливе</span><h2>Часті запитання</h2>{items.map(([q,a])=><details key={q}><summary>{q}<span>＋</span></summary><p>{a}</p></details>)}</section>; }
function Footer() { return <footer><div className="footer-brand"><b>Вкусный узелёк</b><p>Крафтові ковбаси та копченості від виробника.</p></div><div><b>Навігація</b><a href="#catalog">Продукція</a><a href="#about">Про нас</a><a href="#delivery">Доставка</a></div><div><b>Контакти</b><a href="tel:+3805013870">+38 050 138 70</a><span>Пн–Пт · 11:00–16:00</span></div><div><b>Прототип</b><p>Демо-товари та ціни потребують підтвердження виробника.</p></div><small>© {new Date().getFullYear()} Вкусный узелёк</small></footer>; }
function Loader() { return <div className="loader"><span/><span/><span/></div>; }

createRoot(document.getElementById('home-delikates-root')).render(<App />);
