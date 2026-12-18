/* POS Master local Code 128-B SVG renderer. ASCII printable input; MIT-compatible pattern table derived from public Code 128 symbology data. */
(()=>{'use strict';
const P=['11011001100', '11001101100', '11001100110', '10010011000', '10010001100', '10001001100', '10011001000', '10011000100', '10001100100', '11001001000', '11001000100', '11000100100', '10110011100', '10011011100', '10011001110', '10111001100', '10011101100', '10011100110', '11001110010', '11001011100', '11001001110', '11011100100', '11001110100', '11101101110', '11101001100', '11100101100', '11100100110', '11101100100', '11100110100', '11100110010', '11011011000', '11011000110', '11000110110', '10100011000', '10001011000', '10001000110', '10110001000', '10001101000', '10001100010', '11010001000', '11000101000', '11000100010', '10110111000', '10110001110', '10001101110', '10111011000', '10111000110', '10001110110', '11101110110', '11010001110', '11000101110', '11011101000', '11011100010', '11011101110', '11101011000', '11101000110', '11100010110', '11101101000', '11101100010', '11100011010', '11101111010', '11001000010', '11110001010', '10100110000', '10100001100', '10010110000', '10010000110', '10000101100', '10000100110', '10110010000', '10110000100', '10011010000', '10011000010', '10000110100', '10000110010', '11000010010', '11001010000', '11110111010', '11000010100', '10001111010', '10100111100', '10010111100', '10010011110', '10111100100', '10011110100', '10011110010', '11110100100', '11110010100', '11110010010', '11011011110', '11011110110', '11110110110', '10101111000', '10100011110', '10001011110', '10111101000', '10111100010', '11110101000', '11110100010', '10111011110', '10111101110', '11101011110', '11110101110', '11010000100', '11010010000', '11010011100', '11000111010', '11'];
function JsBarcode(target,value,options={}){
 if(typeof target==='string')target=document.querySelector(target);
 if(!target)throw new Error('Barcode SVG target not found');
 const raw=String(value??'');if(!raw.length)throw new Error('Barcode value is empty');
 const chars=[...raw].map(ch=>{const n=ch.codePointAt(0);return n>=32&&n<=126?n-32:63-32});
 const codes=[104,...chars];let sum=104;for(let i=0;i<chars.length;i++)sum+=chars[i]*(i+1);codes.push(sum%103,106);
 let bits=codes.map(n=>P[n]).join('')+P[107];
 const module=Math.max(.5,Number(options.width)||1),height=Math.max(8,Number(options.height)||40),margin=Math.max(0,Number(options.margin)||0),total=bits.length*module+margin*2;
 const ns='http://www.w3.org/2000/svg';target.replaceChildren();target.setAttribute('xmlns',ns);target.setAttribute('viewBox',`0 0 ${total} ${height+margin*2}`);target.setAttribute('width',String(total));target.setAttribute('height',String(height+margin*2));target.setAttribute('role','img');target.setAttribute('aria-label',`Code 128 barcode ${raw}`);
 const bg=options.background||'#fff',fg=options.lineColor||'#000';if(bg!=='transparent'){const r=document.createElementNS(ns,'rect');r.setAttribute('width',String(total));r.setAttribute('height',String(height+margin*2));r.setAttribute('fill',bg);target.appendChild(r)}
 let i=0;while(i<bits.length){if(bits[i]==='0'){i++;continue}let j=i+1;while(j<bits.length&&bits[j]==='1')j++;const r=document.createElementNS(ns,'rect');r.setAttribute('x',String(margin+i*module));r.setAttribute('y',String(margin));r.setAttribute('width',String((j-i)*module));r.setAttribute('height',String(height));r.setAttribute('fill',fg);target.appendChild(r);i=j}
 return target;
}
window.JsBarcode=JsBarcode;
})();
