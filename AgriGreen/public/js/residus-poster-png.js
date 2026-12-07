'use strict';

const posterButton = document.querySelector('[data-poster-png]');
if (posterButton) {
    const preview = document.querySelector('[data-poster-preview]');
    const notice = document.querySelector('[data-share-notice]');
    function density(bytes) {
        const data = new Uint8Array(21);
        const view = new DataView(data.buffer);
        view.setUint32(0, 9);
        data.set([112,72,89,115], 4);
        view.setUint32(8,11811);
        view.setUint32(12,11811);
        data[16]=1;
        let crc=0xffffffff;
        for (const value of data.subarray(4,17)) {
            crc ^= value;
            for (let bit=0;bit<8;bit++) crc=(crc>>>1)^((crc&1)?0xedb88320:0);
        }
        view.setUint32(17, (crc ^ 0xffffffff) >>> 0);
        const chunks=[bytes.subarray(0,8)];
        const original=new DataView(bytes.buffer);
        for(let i=8;i<bytes.length;){
            const length=original.getUint32(i)+12;
            const mark=String.fromCharCode(...bytes.subarray(i+4,i+8));
            if(mark!=='pHYs') chunks.push(bytes.subarray(i,i+length));
            if(mark==='IHDR') chunks.push(data);
            i+=length;
        }
        return new Blob(chunks,{type:'image/png'});
    }
    posterButton.addEventListener('click', async () => {
        const form = document.querySelector('[data-poster-options]');
        if (!form.reportValidity()) return;
        posterButton.disabled = true;
        try {
            const png = preview.querySelector('img');
            await png.decode();
            const width=Number(preview.style.getPropertyValue('--paper-w'));
            const height=Number(preview.style.getPropertyValue('--paper-h'));
            const mm=300/25.4;
            const canvas=document.createElement('canvas');
            canvas.width=Math.round(width*mm);canvas.height=Math.round(height*mm);
            const ctx=canvas.getContext('2d');
            if (!ctx) throw new Error('Canvas indisponible');
            ctx.scale(canvas.width/width,canvas.height/height);
            const accent=getComputedStyle(preview).getPropertyValue('--poster-accent').trim();
            const model=preview.dataset.modele, border=12;
            const qrSize=Number(form.elements.taille.value);
            const infoTop=height-qrSize-20;
            const left=preview.dataset.disposition==='gauche';
            ctx.fillStyle=model==='ecologie'?'#f5f1e8':'#ffffff';ctx.fillRect(0,0,width,height);
            ctx.fillStyle=accent;ctx.fillRect(0,0,width,26);
            ctx.fillStyle='#ffffff';ctx.font='bold 9px sans-serif';ctx.fillText('AgriGreen',border,16);
            ctx.fillStyle='#172b20';
            function paragraph(value,x,y,max,size,bold=false,limit=Infinity) {
                ctx.font=(bold?'bold ':'')+size+'px sans-serif';
                let line='', n=0;
                for (const chr of [...value]) {
                    if (chr!=='\n' && ctx.measureText(line+chr).width<=max) {line+=chr;continue;}
                    ctx.fillText(line.trim(),x,y);
                    y+=size*1.24;
                    if (++n>=limit) return y;
                    line=chr==='\n'?'':chr;
                }
                if(line) ctx.fillText(line.trim(),x,y);
                return y+size*1.24;
            }
            let y=40;
            y=paragraph(preview.querySelector('h2').textContent,border,y,width-2*border,model==='publicite'?11:9,true,4);
            for(const el of preview.querySelectorAll(':scope > p:not(.residu-poster-logo)')){
                if(!el.hidden && el.textContent.trim()) y=paragraph(el.textContent.trim(),border,y+2,width-2*border,4.8,false,5);
            }
            const art=preview.querySelector('[data-poster-art]');
            if(!art.hidden && y+8<infoTop){
                const span=infoTop-y-10;
                const sky=ctx.createLinearGradient(0,y,0,infoTop);
                sky.addColorStop(0,'#dcfce7');sky.addColorStop(1,'#f5f1e8');
                ctx.fillStyle=sky;ctx.fillRect(border,y,width-2*border,span);
                ctx.fillStyle='#d2ac65';ctx.beginPath();ctx.arc(width*.76,y+span*.28,Math.min(11,span*.14),0,2*Math.PI);ctx.fill();
                for(let i=0;i<3;i++){
                    ctx.fillStyle=['#8eb589','#4d865d',accent][i];ctx.beginPath();
                    ctx.moveTo(border,y+span);ctx.lineTo(border,y+span*(.48+i*.14));
                    ctx.bezierCurveTo(width*.36,y+span*(.26+i*.15),width*.57,y+span*(.9+i*.04),width-border,y+span*(.47+i*.16));
                    ctx.lineTo(width-border,y+span);ctx.closePath();ctx.fill();
                }
            }
            ctx.fillStyle='#edf3e8';ctx.fillRect(border,infoTop,width-2*border,qrSize+8);
            ctx.imageSmoothingEnabled=false;
            ctx.drawImage(png,left?border+4:width-border-qrSize-4,infoTop+4,qrSize,qrSize);
            ctx.fillStyle=accent;
            paragraph(preview.querySelector('.residu-poster-qr p').textContent,left?border+qrSize+9:border+5,
                infoTop+13,width-2*border-qrSize-14,5.2,true,6);
            const raw=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
            if (!raw) throw new Error('Export indisponible');
            const blob=density(new Uint8Array(await raw.arrayBuffer()));
            const href=URL.createObjectURL(blob);
            const link=document.createElement('a');link.href=href;
            link.download='AgriGreen-'+preview.dataset.paper+'-'+preview.dataset.orientation+'.png';
            link.click();setTimeout(()=>URL.revokeObjectURL(href),30000);
            notice.textContent='Affiche PNG prête (300 ppp).';
        } catch {
            notice.textContent='Impossible de générer l’affiche PNG.';
        } finally {
            posterButton.disabled=false;
        }
    });
}
