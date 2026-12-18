/* POS Master - shared invoice / receipt module (Frontend + Admin Panel)
   - Settings live inside the shared 'pos-global-settings' localStorage key under "invoice".
   - Every printed / previewed invoice is built by html(); toggles from Settings decide what appears. */
(()=>{'use strict';
const KEY='pos-global-settings';
const OPTIONS=[
{key:'logo',label:'Show shop logo',def:true},
{key:'shopName',label:'Show shop name',def:true},
{key:'invoiceNo',label:'Show invoice number',def:true},
{key:'date',label:'Show invoice date',def:true},
{key:'customer',label:'Show customer details',def:true},
{key:'sku',label:'Show item SKU',def:true},
{key:'unitPrice',label:'Show item unit price',def:true},
{key:'subtotal',label:'Show subtotal',def:true},
{key:'discount',label:'Show discount line',def:false},
{key:'payment',label:'Print payment method',def:true},
{key:'paidDetails',label:'Show paid, return & due amounts',def:true},
{key:'note',label:'Show footer note',def:true}
];
const DEFAULT_NOTE='Thank you for shopping with us.';
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function all(){try{return JSON.parse(localStorage.getItem(KEY))||{}}catch{return {}}}
function read(){const s=all().invoice||{},out={};OPTIONS.forEach(o=>out[o.key]=typeof s[o.key]==='boolean'?s[o.key]:o.def);out.note=typeof s.note==='string'?s.note:DEFAULT_NOTE;out.paperSize=s.paperSize==='A4'?'A4':'80mm';return out}
/* write(patch, base): base is the caller's full settings object so store/currency/theme are never lost */
function write(patch,base){const g=base||all();g.invoice={...read(),...patch};try{localStorage.setItem(KEY,JSON.stringify(g))}catch(e){}return g.invoice}

const CSS=`
.rc{font:13px/1.55 Poppins,Arial,sans-serif;color:#111;width:100%;max-width:380px;margin:0 auto}
.rc-head{text-align:center;margin-bottom:12px}
.rc-logo{width:46px;height:46px;border-radius:12px;background:#39ff14;color:#101510;display:grid;place-items:center;font-weight:700;font-size:22px;margin:0 auto 6px}
.rc-shop{font-weight:700;font-size:16px}
.rc-title{letter-spacing:2px;font-size:11px;color:#555;margin-top:2px}
.rc-meta{display:grid;gap:2px;border-top:1px dashed #999;border-bottom:1px dashed #999;padding:8px 0;margin-bottom:8px}
.rc-row{display:flex;justify-content:space-between;gap:12px}
.rc-row span:first-child{color:#555}
.rc-row b{font-weight:600;text-align:right}
.rc-cust{margin-bottom:8px;padding-bottom:8px;border-bottom:1px dashed #999}
.rc table{width:100%;border-collapse:collapse;margin-bottom:8px}
.rc th{font-size:11px;text-transform:uppercase;letter-spacing:.4px;color:#555;text-align:left;padding:5px 0;border-bottom:1px solid #ccc}
.rc td{padding:5px 0;vertical-align:top;font-size:13px;border-bottom:0}
.rc th.n,.rc td.n{text-align:right;white-space:nowrap;padding-left:8px}
.rc small{display:block;color:#666;font-size:11px}
.rc-tot{border-top:1px dashed #999;padding-top:8px;display:grid;gap:3px}
.rc-tot .grand{font-size:15px;font-weight:700;border-top:1px solid #111;margin-top:4px;padding-top:6px}
.rc-pay{border-top:1px dashed #999;margin-top:8px;padding-top:8px;display:grid;gap:3px}
.rc-note{text-align:center;margin-top:14px;padding-top:10px;border-top:1px dashed #999;color:#333;font-size:12px;white-space:pre-line}
.rc-paper{background:#fff;color:#111;border:1px dashed #cfd8cf;border-radius:10px;padding:18px;max-height:62vh;overflow:auto}
.inv-modal{width:min(460px,100%)!important}
.rc-paper[data-paper-size="A4"] .rc{max-width:190mm;width:100%}
.rc-paper[data-paper-size="80mm"] .rc{max-width:72mm;width:100%}
.rc-copy{page-break-after:always;break-after:page}.rc-copy:last-child{page-break-after:auto;break-after:auto}`;
(function injectStyle(){if(document.getElementById('pos-invoice-style'))return;const s=document.createElement('style');s.id='pos-invoice-style';s.textContent=CSS;document.head.appendChild(s)})();

function fmt(n){const g=all(),cur=g.currency||'৳';return cur+Number(n||0).toLocaleString('en-BD',{minimumFractionDigits:2,maximumFractionDigits:2})}
const has=v=>v!==undefined&&v!==null&&v!=='';

/* inv = {id,date,customer,customerPhone,items:[{name,sku,qty,price}],subtotal,discount,total,method,paid,change,due} */
function html(inv,opt){
 opt=opt||read();const g=all(),store=g.store||'My Store',items=inv.items||[];
 const subtotal=has(inv.subtotal)?Number(inv.subtotal):items.reduce((a,x)=>a+x.price*x.qty,0);
 const discount=Number(inv.discount||0),total=has(inv.total)?Number(inv.total):Math.max(0,subtotal-discount);
 let h='<div class="rc">';
 if(opt.logo||opt.shopName){h+='<div class="rc-head">'+(opt.logo?`<div class="rc-logo">${esc((store.trim()[0]||'P').toUpperCase())}</div>`:'')+(opt.shopName?`<div class="rc-shop">${esc(store)}</div>`:'')+'<div class="rc-title">INVOICE</div></div>'}
 else h+='<div class="rc-head"><div class="rc-title">INVOICE</div></div>';
 const meta=[];
 if(opt.invoiceNo)meta.push(['Invoice No',`#${esc(inv.id)}`]);
 if(opt.date&&inv.date)meta.push(['Date',esc(inv.date)]);
 if(opt.payment&&inv.method)meta.push(['Payment Method',esc(inv.method)]);
 if(meta.length)h+='<div class="rc-meta">'+meta.map(m=>`<div class="rc-row"><span>${m[0]}</span><b>${m[1]}</b></div>`).join('')+'</div>';
 if(opt.customer){h+='<div class="rc-cust"><div class="rc-row"><span>Customer</span><b>'+esc(inv.customer||'Walk-in')+'</b></div>'+(inv.customerPhone?`<div class="rc-row"><span>Phone</span><b>${esc(inv.customerPhone)}</b></div>`:'')+'</div>'}
 h+='<table><thead><tr><th>Item</th><th class="n">Qty</th>'+(opt.unitPrice?'<th class="n">Price</th>':'')+'<th class="n">Total</th></tr></thead><tbody>';
 h+=items.map(x=>`<tr><td>${esc(x.name)}${opt.sku&&x.sku?`<small>${esc(x.sku)}</small>`:''}${Number(x.mrp)>0?`<small>MRP: ${fmt(x.mrp)}</small>`:''}</td><td class="n">${esc(x.qty)}</td>${opt.unitPrice?`<td class="n">${fmt(x.price)}</td>`:''}<td class="n">${fmt(x.price*x.qty)}</td></tr>`).join('')||`<tr><td colspan="${opt.unitPrice?4:3}">No items</td></tr>`;
 h+='</tbody></table><div class="rc-tot">';
 if(opt.subtotal)h+=`<div class="rc-row"><span>Subtotal</span><b>${fmt(subtotal)}</b></div>`;
 if(opt.discount)h+=`<div class="rc-row"><span>Discount</span><b>- ${fmt(discount)}</b></div>`;
 h+=`<div class="rc-row grand"><span>Total</span><b>${fmt(total)}</b></div></div>`;
 if(opt.paidDetails&&(has(inv.paid)||has(inv.change)||has(inv.due))){h+='<div class="rc-pay">'+(has(inv.paid)?`<div class="rc-row"><span>Paid</span><b>${fmt(inv.paid)}</b></div>`:'')+`<div class="rc-row"><span>Return</span><b>${fmt(inv.change||0)}</b></div><div class="rc-row"><span>Due</span><b>${fmt(inv.due||0)}</b></div></div>`}
 if(opt.note&&String(opt.note).trim())h+=`<div class="rc-note">${esc(opt.note)}</div>`;
 return h+'</div>';
}

function printDoc(inv,copies=1){const opt=read(),a4=opt.paperSize==='A4',size=a4?'A4':'80mm auto',margin=a4?'10mm':'3mm',width=a4?'190mm':'72mm',count=Math.max(1,Math.min(5,Number(copies)||1));const pages=Array.from({length:count},()=>`<section class="rc-copy" style="width:${width};margin:0 auto">${html(inv,opt)}</section>`).join('');return `<!doctype html><html><head><meta charset="utf-8"><title>Invoice #${esc(inv.id)}</title><style>@page{size:${size};margin:${margin}}body{margin:0;padding:${margin};background:#fff;font-family:Arial,sans-serif}${CSS.replace(/Poppins,/g,'')} .rc{max-width:${width};width:100%;margin:0 auto}.rc-copy{page-break-after:always;break-after:page}.rc-copy:last-child{page-break-after:auto;break-after:auto}</style></head><body>${pages}</body></html>`}
function print(inv,copies=1){
 const f=document.createElement('iframe');f.setAttribute('aria-hidden','true');f.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0';document.body.appendChild(f);
 const d=f.contentWindow.document;d.open();d.write(printDoc(inv,copies));d.close();
 setTimeout(()=>{try{f.contentWindow.focus();f.contentWindow.print()}finally{setTimeout(()=>f.remove(),2000)}},200);
}
let current=null,currentCopies=1,currentFrontend=false;
function show(inv,options={}){
 const root=document.getElementById('modalRoot');if(!root)return;current=inv;currentFrontend=!!options.frontend;currentCopies=currentFrontend?Math.max(1,Math.min(5,Number(localStorage.getItem('pos-frontend-invoice-copies'))||1)):1;
 const paper=read().paperSize;const copies=Array.from({length:currentCopies},()=>`<section class="rc-copy">${html(inv)}</section>`).join('');
 root.innerHTML=`<div class="modal-backdrop" data-inv-backdrop><div class="modal inv-modal"><div class="modal-head"><h3>Invoice #${esc(inv.id)}</h3><button type="button" class="modal-close" data-inv-close aria-label="Close">×</button></div>${currentFrontend?`<div class="field" style="margin:10px 0"><label>Print Copies</label><select data-inv-copies><option value="1" ${currentCopies===1?'selected':''}>1 Copy</option><option value="2" ${currentCopies===2?'selected':''}>2 Copies</option><option value="3" ${currentCopies===3?'selected':''}>3 Copies</option><option value="4" ${currentCopies===4?'selected':''}>4 Copies</option><option value="5" ${currentCopies===5?'selected':''}>5 Copies</option></select></div>`:''}<div class="rc-paper" id="invCopiesPreview" data-paper-size="${paper}">${copies}</div><div class="actions" style="margin-top:14px"><button type="button" class="btn primary" data-inv-print>Print Invoice</button><button type="button" class="btn" data-inv-close>Close</button></div></div></div>`;
}
document.addEventListener('change',e=>{if(e.target.matches('[data-inv-copies]')){currentCopies=Math.max(1,Math.min(5,Number(e.target.value)||1));try{localStorage.setItem('pos-frontend-invoice-copies',String(currentCopies))}catch{}const preview=document.getElementById('invCopiesPreview');if(preview&&current){preview.innerHTML=Array.from({length:currentCopies},()=>`<section class="rc-copy">${html(current)}</section>`).join('')}}});
document.addEventListener('click',e=>{
 if(e.target.closest('[data-inv-print]')){if(current)print(current,currentCopies);return}
 if(e.target.closest('[data-inv-close]')||e.target.matches('[data-inv-backdrop]')){const root=document.getElementById('modalRoot');if(root)root.innerHTML='';current=null}
});
window.POSInvoice={options:OPTIONS,read,write,html,print,show,esc};
})();
