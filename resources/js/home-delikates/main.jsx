import React, { useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../../css/home-delikates-extras.css';
import { analytics } from './analytics';

const root = document.getElementById('home-delikates-root');
const base = root?.dataset.base ?? '/denisnch1';
const store = JSON.parse(root?.dataset.store || '{}');
const initialCategory = root?.dataset.category ?? '';
const initialProduct = root?.dataset.product ?? '';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const money = (minor) => new Intl.NumberFormat(store.locale === 'uk' ? 'uk-UA' : store.locale || 'uk-UA', { style: 'currency', currency: store.currency || 'UAH', maximumFractionDigits: 0 }).format(minor / 100);
const commerce = (variant) => variant?.commerce ?? {};
const isMeasured = (variant) => commerce(variant).sale_mode === 'measured';
const minimumFor = (variant) => commerce(variant).minimum_quantity ?? 1;
const stepFor = (variant) => commerce(variant).quantity_step ?? 1;
const availableFor = (variant) => commerce(variant).available_quantity;
const linePrice = (variant, quantity) => isMeasured(variant)
    ? Math.round(commerce(variant).price_minor * quantity / commerce(variant).price_basis_quantity)
    : commerce(variant).price_minor * quantity;
const quantityLabel = (variant, quantity) => isMeasured(variant) ? `${quantity} г` : `${quantity} шт.`;
const priceBasisLabel = (variant) => isMeasured(variant) ? 'за 100 г' : 'за одиницю';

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
    const [data, setData] = useState({ brand: {}, features: {}, categories: [], attributes: [], products: [] });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [category, setCategory] = useState(initialCategory);
    const [search, setSearch] = useState('');
    const [sort, setSort] = useState('featured');
    const [options, setOptions] = useState([]);
    const [selected, setSelected] = useState(null);
    const [cartOpen, setCartOpen] = useState(false);
    const [checkoutOpen, setCheckoutOpen] = useState(false);
    const [callbackOpen, setCallbackOpen] = useState(false);
    const [cart, setCart] = useState(() => JSON.parse(localStorage.getItem('hd-cart') || '[]'));

    useEffect(() => {
        request('/api/catalog')
            .then((payload) => { setData(payload); if (initialProduct) setSelected(payload.products.find((item) => item.slug === initialProduct) ?? null); })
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
        const quantity = line.quantity ?? line.desiredWeightGrams ?? minimumFor(variant);
        return product && variant ? { ...line, quantity, product, variant } : null;
    }).filter(Boolean), [cart, data.products]);
    const cartCount = cartLines.length;
    const total = cartLines.reduce((sum, line) => sum + linePrice(line.variant, line.quantity), 0);

    function addToCart(product, variantId, requestedQuantity = null) {
        const variant = product.variants.find((item) => item.id === variantId);
        const requested = requestedQuantity ?? minimumFor(variant);
        setCart((current) => {
            const existing = current.find((line) => line.variantId === variantId);
            return existing
                ? current.map((line) => line.variantId === variantId ? { productId: product.id, variantId, quantity: requested } : line)
                : [...current, { productId: product.id, variantId, quantity: requested }];
        });
        setSelected(null);
        setCartOpen(true);
        analytics.track('add_to_cart', { product_id: product.id, variant_id: variantId });
    }

    function updateQuantity(variantId, quantity) {
        setCart((current) => quantity <= 0 ? current.filter((line) => line.variantId !== variantId) : current.map((line) => line.variantId === variantId ? { ...line, quantity } : line));
    }

    return <div className="shop-shell">
        <Announcement />
        <Header cartCount={cartCount} onCart={() => setCartOpen(true)} />
        <main>
            <Hero onCatalog={() => document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth' })} />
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
            <Faq />
        </main>
        <Footer />
        {data.features.callbacks && <button className="callback-fab" onClick={() => setCallbackOpen(true)} aria-label="Відкрити форму зворотного дзвінка"><span>☎</span> Передзвоніть мені</button>}
        {selected && <ProductModal product={selected} onClose={() => setSelected(null)} onAdd={addToCart} />}
        <CartDrawer open={cartOpen} lines={cartLines} total={total} onClose={() => setCartOpen(false)} updateQuantity={updateQuantity} onCheckout={() => { analytics.track('checkout_started', { total_minor: total }); setCartOpen(false); setCheckoutOpen(true); }} />
        {checkoutOpen && <Checkout lines={cartLines} total={total} onClose={() => setCheckoutOpen(false)} onSuccess={() => { setCart([]); setCheckoutOpen(false); }} />}
        {callbackOpen && <CallbackModal onClose={() => setCallbackOpen(false)} />}
    </div>;
}

function Announcement() { return <div className="announcement">{store.tagline}</div>; }
function Header({ cartCount, onCart }) {
    return <header className="site-header"><a className="brand" href={base}><img src="/images/home-delikates-logo.png" alt={`Логотип ${store.name}`} /><span><b>{store.name}</b><small>{store.tagline}</small></span></a><nav><a href="#catalog">Продукція</a><a href="#about">Про нас</a><a href="#delivery">Доставка</a></nav><div className="header-actions"><a className="phone" href={`tel:${store.phone}`}>{store.phone_display}</a><button className="cart-button" onClick={onCart} aria-label={`Кошик, позицій: ${cartCount}`}>Кошик <span>{cartCount}</span></button></div></header>;
}
function Hero({ onCatalog }) { return <section className="hero"><div className="hero-copy"><span className="eyebrow light">Від виробника · з 2007 року</span><h1>Справжній смак<br /><em>домашніх</em> делікатесів</h1><p>Крафтові ковбаси та копченості з натурального м’яса. Готуємо малими партіями, пакуємо з турботою, доставляємо по Україні.</p><div className="hero-actions"><button className="primary light-button" onClick={onCatalog}>Обрати смак</button></div><div className="hero-metrics"><div><b>17+</b><span>років досвіду</span></div><div><b>100%</b><span>натуральне м’ясо</span></div><div><b>24–48 год</b><span>на відправлення</span></div></div></div><div className="hero-visual"><div className="meat-board"><div className="sausage s1"/><div className="sausage s2"/><div className="sausage s3"/><div className="herb h1">✦</div><div className="herb h2">⌁</div><span className="seal">Власне<br/>виробництво</span></div></div></section>; }
function TrustStrip() { return <section className="trust-strip"><div><span>♨</span><b>Натуральне копчення</b><small>На трісці фруктових порід</small></div><div><span>✦</span><b>Свіжі партії</b><small>Без тривалого складування</small></div><div><span>▣</span><b>Надійне пакування</b><small>Зберігаємо смак у дорозі</small></div><div><span>◇</span><b>Відправка по Україні</b><small>Новою поштою</small></div></section>; }
function CategoryRail({ categories, active, onChange }) { return <section className="category-section"><div className="section-heading compact"><div><span className="eyebrow">Обирайте своє</span><h2>Категорії продукції</h2></div><button className="text-action" onClick={() => onChange('')}>Дивитися все →</button></div><div className="category-rail"><button className={!active ? 'active' : ''} onClick={() => onChange('')}><span>✦</span><b>Уся продукція</b><small>Весь каталог</small></button>{categories.map((item, index) => <button key={item.id} className={active === item.slug ? 'active' : ''} onClick={() => { onChange(item.slug); analytics.track('category_view', { category_id: item.id }); document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth' }); }}><span>{['◉','♨','◒','◎','◈','□'][index % 6]}</span><b>{item.name}</b><small>{item.products_count} позицій</small></button>)}</div></section>; }
function FilterPanel({ attributes, options, setOptions, clear }) { return <aside className="filter-panel"><div className="filter-title"><b>Фільтри</b><button onClick={clear}>Очистити</button></div>{attributes.map((attribute) => <fieldset key={attribute.id}><legend>{attribute.name}</legend>{attribute.options.map((option) => <label key={option.id}><input type="checkbox" checked={options.includes(option.id)} onChange={() => setOptions((current) => current.includes(option.id) ? current.filter((id) => id !== option.id) : [...current, option.id])}/><span>{option.name}</span></label>)}</fieldset>)}</aside>; }
function ProductVisual({ product, small = false }) { const image = product.images?.[0]; return image ? <img className="product-image" src={image.url} alt={image.alt_text} /> : <div className={`product-visual tone-${product.visual_tone} ${small ? 'small' : ''}`}><div className="cut c1"/><div className="cut c2"/><div className="grain">✦</div><span>ДЕМО</span></div>; }
function ProductCard({ product, onOpen, onAdd }) { const variant = product.variants[0]; const available = availableFor(variant); const minimum = minimumFor(variant); const disabled = !variant || (available !== null && available < minimum); const open = (event) => { event.preventDefault(); analytics.track('product_view', { product_id: product.id }); onOpen(product); }; return <article className="product-card"><a href={`${base}/products/${product.slug}`} className="product-image-button" style={{display:'block'}} onClick={open}><ProductVisual product={product}/>{product.is_featured && <span className="badge">Рекомендуємо</span>}</a><div className="product-card-body"><span className="category-name">{product.category?.name}</span><h3><a href={`${base}/products/${product.slug}`} style={{color:'inherit',textDecoration:'none'}} onClick={open}>{product.name}</a></h3><p>{product.short_description}</p><div className="product-meta"><span>від {quantityLabel(variant, minimum)}</span><span>{available === null ? 'наявність уточнюється' : `доступно ${quantityLabel(variant, available)}`}</span></div><div className="product-buy"><div><small>{priceBasisLabel(variant)}</small><strong>{variant ? money(commerce(variant).price_minor) : '—'}</strong></div><button disabled={disabled} onClick={() => variant && onAdd(product, variant.id, minimum)}>{disabled ? 'Немає в наявності' : 'До кошика'}</button></div></div></article>; }
function ProductModal({ product, onClose, onAdd }) { const [variantId, setVariantId] = useState(product.variants[0]?.id); const variant = product.variants.find((v) => v.id === variantId); const [quantity, setQuantity] = useState(minimumFor(variant)); useEffect(() => setQuantity(minimumFor(variant)), [variantId]); const estimated = variant ? linePrice(variant, quantity) : 0; const shareUrl = `${base}/products/${product.slug}`; const share = async () => { if (navigator.share) await navigator.share({ title: product.name, text: product.short_description, url: shareUrl }); else await navigator.clipboard.writeText(shareUrl); }; return <Modal onClose={onClose} className="product-modal"><div className="modal-product-grid"><ProductVisual product={product}/><div className="modal-product-copy"><span className="category-name">{product.category?.name}</span><h2>{product.name}</h2><p>{product.description}</p>{product.composition && <div className="info-line"><b>Склад</b><span>{product.composition}</span></div>}{product.storage_conditions && <div className="info-line"><b>Зберігання</b><span>{product.storage_conditions}</span></div>}<button type="button" className="text-action" onClick={share}>Поділитися / скопіювати посилання</button><label className="variant-select">Варіант<select value={variantId} onChange={(e) => setVariantId(Number(e.target.value))}>{product.variants.map((v) => <option key={v.id} value={v.id}>{v.label} — {money(commerce(v).price_minor)} / {isMeasured(v) ? '100 г' : 'шт.'}</option>)}</select></label><label className="variant-select">{isMeasured(variant) ? 'Бажана вага' : 'Кількість'}<input type="number" min={minimumFor(variant)} step={stepFor(variant)} max={availableFor(variant) ?? undefined} value={quantity} onChange={(e)=>setQuantity(Number(e.target.value))}/></label>{isMeasured(variant) && <small>Після зважування фактична вага може відрізнятися до ±20%. Точну суму підтвердить менеджер.</small>}<button className="primary full" onClick={() => onAdd(product, variantId, quantity)}>Додати · {isMeasured(variant) ? 'орієнтовно ' : ''}{money(estimated)}</button></div></div></Modal>; }
function CartDrawer({ open, lines, total, onClose, updateQuantity, onCheckout }) { return <><div className={`drawer-backdrop ${open ? 'open' : ''}`} onClick={onClose}/><aside className={`cart-drawer ${open ? 'open' : ''}`} aria-hidden={!open}><div className="drawer-head"><div><span className="eyebrow">Ваше замовлення</span><h2>Кошик</h2></div><button className="close" onClick={onClose}>×</button></div><div className="cart-lines">{lines.length ? lines.map((line) => <div className="cart-line" key={line.variant.id}><ProductVisual product={line.product} small/><div><b>{line.product.name}</b><span>{money(commerce(line.variant).price_minor)} / {isMeasured(line.variant) ? '100 г' : 'шт.'}</span><div className="quantity"><button onClick={() => updateQuantity(line.variant.id, line.quantity <= minimumFor(line.variant) ? 0 : line.quantity - stepFor(line.variant))}>−</button><span>{quantityLabel(line.variant, line.quantity)}</span><button disabled={availableFor(line.variant) !== null && line.quantity + stepFor(line.variant) > availableFor(line.variant)} onClick={() => updateQuantity(line.variant.id, line.quantity + stepFor(line.variant))}>+</button></div></div><strong>{isMeasured(line.variant) ? '≈ ' : ''}{money(linePrice(line.variant, line.quantity))}</strong></div>) : <div className="empty-state"><strong>Кошик порожній</strong><p>Тут ще пахне тільки димом.</p></div>}</div>{lines.length > 0 && <div className="cart-footer"><div><span>Разом</span><strong>{money(total)}</strong></div><small>Для вагових позицій точну вагу та суму менеджер підтвердить після комплектації.</small><button className="primary full" onClick={onCheckout}>Оформити замовлення</button></div>}</aside></>; }
function Checkout({ lines, total, onClose, onSuccess }) {
    const [form, setForm] = useState({ customer_name:'', phone:'', email:'', city:'', warehouse:'', comment:'', communication_channel:'telegram', communication_recipient:'' });
    const [status, setStatus] = useState({ busy:false, error:'', success:'', statusUrl:'' });
    const [idempotencyKey] = useState(() => crypto.randomUUID());
    const contactLabel = form.communication_channel === 'email' ? 'Email для повідомлень' : form.communication_channel === 'telegram' ? 'Telegram username або телефон' : 'Номер для повідомлень';
    const submit = async (e) => { e.preventDefault(); setStatus({busy:true,error:'',success:'',statusUrl:''}); try { const result = await request('/api/orders', { method:'POST', body:JSON.stringify({...form,idempotency_key:idempotencyKey,delivery_method:'nova_poshta_warehouse',payment_method:'cod',items:lines.map((line)=>isMeasured(line.variant)?{variant_id:line.variant.id,desired_weight_grams:line.quantity}:{variant_id:line.variant.id,quantity:line.quantity})}) }); analytics.track('order_created', { total_minor: result.order.total_minor }); setStatus({busy:false,error:'',success:`${result.message} Номер: ${result.order.public_id.slice(0,8)}.`,statusUrl:result.order.status_url}); } catch (err) { setStatus({busy:false,error:err.message,success:'',statusUrl:''}); } };
    return <Modal onClose={onClose}><form className="checkout-form" onSubmit={submit}><span className="eyebrow">Оформлення</span><h2>Куди доставити смак?</h2><div className="form-grid"><Field label="Ім’я" name="customer_name" form={form} setForm={setForm} required/><Field label="Телефон" name="phone" form={form} setForm={setForm} required/><Field label="Email" name="email" type="email" form={form} setForm={setForm}/><Field label="Місто" name="city" form={form} setForm={setForm} required/><Field label="Відділення Нової пошти" name="warehouse" form={form} setForm={setForm} required wide/><label>Як з вами зв’язатися?<select value={form.communication_channel} onChange={(e)=>setForm({...form,communication_channel:e.target.value,communication_recipient:e.target.value==='email'?form.email:['sms','whatsapp','viber'].includes(e.target.value)?form.phone:''})}>{communicationOptions.map(([value,label])=><option key={value} value={value}>{label}</option>)}</select></label><Field label={contactLabel} name="communication_recipient" type={form.communication_channel==='email'?'email':'text'} form={form} setForm={setForm} required/><Field label="Коментар" name="comment" form={form} setForm={setForm} wide textarea/></div>{form.communication_channel==='telegram'&&<p className="channel-note">Для автоматичних повідомлень у Telegram після запуску бота потрібно буде один раз натиснути «Підключити Telegram». До цього менеджер використає вказаний контакт.</p>}{status.error && <div className="error-box">{status.error}</div>}{status.success && <div className="success-box">{status.success}{status.statusUrl && <><br/><a href={status.statusUrl}>Відкрити та зберегти статус замовлення →</a></>}</div>}<div className="checkout-total"><span>До підтвердження менеджером</span><strong>{money(total)}</strong></div><button className="primary full" disabled={status.busy || Boolean(status.success)}>{status.busy ? 'Надсилаємо…' : status.success ? 'Замовлення створено' : 'Підтвердити замовлення'}</button>{status.success && <button type="button" className="text-action" onClick={onSuccess}>Повернутися до каталогу</button>}<small className="fine-print">Оплата в прототипі не списується. Менеджер перевірить наявність і зв’яжеться з вами.</small></form></Modal>;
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
function Story() { return <section className="story" id="about"><div className="story-visual"><div className="smoke-ring r1"/><div className="smoke-ring r2"/><span>2007</span><small>Рік заснування</small></div><div className="story-copy"><span className="eyebrow light">Про нас</span><h2>{store.name}</h2><p>{store.about}</p><blockquote>Жодних компромісів із якістю — тільки чесний склад і перевірені рецепти.</blockquote></div></section>; }
function Delivery() { return <section className="delivery" id="delivery"><div><span className="eyebrow">Від виробництва до вашого столу</span><h2>Доставка без зайвого клопоту</h2></div><div className="steps"><div><span>01</span><b>Оберіть продукцію</b><p>Додайте потрібну вагу та кількість до кошика.</p></div><div><span>02</span><b>Підтвердимо замовлення</b><p>Менеджер перевірить свіжість і наявність партії.</p></div><div><span>03</span><b>Надійно запакуємо</b><p>Підготуємо делікатеси до безпечної подорожі.</p></div><div><span>04</span><b>Відправимо Новою поштою</b><p>Отримаєте номер накладної після відправлення.</p></div></div></section>; }
function B2bBanner({ onOpen }) { return <section className="b2b-banner"><div><span className="eyebrow light">HoReCa · Ритейл · Кейтеринг</span><h2>Крафтові делікатеси для вашого бізнесу</h2><p>Оптові умови, стабільні поставки та асортимент під формат вашого закладу.</p></div><button className="light-button" onClick={onOpen}>Отримати пропозицію</button></section>; }
function Faq() { const items=[['Це вже справжній магазин?','Це функціональний прототип: замовлення та заявки зберігаються, але онлайн-оплата поки не списується.'],['Як відбувається доставка?','Менеджер підтвердить наявність, умови пакування та відправлення Новою поштою.'],['Чи є оптові ціни?','Так, залиште B2B-заявку — пропозиція залежить від асортименту й обсягу.']]; return <section className="faq"><span className="eyebrow">Важливе</span><h2>Часті запитання</h2>{items.map(([q,a])=><details key={q}><summary>{q}<span>＋</span></summary><p>{a}</p></details>)}</section>; }
function Footer() { return <footer><div className="footer-brand"><b>{store.name}</b><p>{store.tagline}</p></div><div><b>Навігація</b><a href="#catalog">Продукція</a><a href="#about">Про нас</a><a href="#delivery">Доставка</a></div><div><b>Контакти</b><a href={`tel:${store.phone}`}>{store.phone_display}</a><span>{store.hours}</span><a href={`${base}/legal/contacts`}>Детальні контакти</a></div><div><b>Правова інформація</b><a href={`${base}/legal/privacy`}>Конфіденційність</a><a href={`${base}/legal/delivery-payment`}>Доставка та оплата</a><a href={`${base}/legal/returns`}>Повернення</a><a href={`${base}/legal/offer`}>Оферта</a></div><small>© {new Date().getFullYear()} {store.name} · Прототип: реквізити й правові тексти потребують затвердження.</small></footer>; }
function Loader() { return <div className="loader"><span/><span/><span/></div>; }

createRoot(root).render(<App />);
