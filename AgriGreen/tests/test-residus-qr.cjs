const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const {inflateSync} = require('node:zlib');
const jsQR = require('../public/vendor/jsqr/jsQR.js');
const port = process.env.AGRIGREEN_TEST_PORT || '8019';
assert.match(port,/^\d{4,5}$/);
const base = 'http://127.0.0.1:'+port+'/index.php?page=';
const expectedOrigin = process.env.AGRIGREEN_QR_TEST_ORIGIN || 'http://192.168.1.6:8081';
const db = process.env.AGRIGREEN_TEST_DB || 'agrigreen_module_c_s12_test_qr';
assert.match(db,/^agrigreen_module_c_s12_test(?:_[a-z0-9_]+)?$/);
const dsn = 'mysql:host=127.0.0.1;port=3306;dbname='+db+';charset=utf8mb4';
const php = process.argv[2] || 'php';
const suffix = Date.now().toString(36);
const out = process.env.AGRIGREEN_TEST_OUTPUT;
function decodeGeneratedPng(bytes) {
    const width = bytes.readUInt32BE(16), height = bytes.readUInt32BE(20);
    const chunks = [];
    for (let i=8; i<bytes.length;) {
        const length=bytes.readUInt32BE(i);
        if (bytes.toString('ascii',i+4,i+8)==='IDAT') chunks.push(bytes.subarray(i+8,i+8+length));
        i += 12 + length;
    }
    const raw=inflateSync(Buffer.concat(chunks)), rgba=new Uint8ClampedArray(width*height*4);
    for(let y=0;y<height;y++) {
        assert.equal(raw[y*(width+1)],0);
        for(let x=0;x<width;x++) {
            const pixel=raw[y*(width+1)+x+1], index=(y*width+x)*4;
            rgba.set([pixel,pixel,pixel,255],index);
        }
    }
    return jsQR(rgba,width,height)?.data;
}
class Visitor {
    cookie = '';
    async request(page, expected = 200, form) {
        const response=await fetch(base+page,{redirect:'manual',headers:{Cookie:this.cookie},method:form?'POST':'GET',
            body:form&&new URLSearchParams(form)});
        const session=response.headers.getSetCookie()[0];
        if(session) this.cookie=session.split(';')[0];
        const bytes=Buffer.from(await response.arrayBuffer());
        assert.equal(response.status,expected,page+' '+bytes.toString().slice(0,240));
        return {headers:response.headers, bytes, text:bytes.toString()};
    }
    async login(email,password) {
        const csrf = (await this.request('connexion')).text.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
        return this.request('connexion',303,{email,password,csrf});
    }
}
async function run(){
    const people={};
    for(const role of ['owner','buyer','admin']){
        const name=role+'_'+suffix, email=name+'@example.test', password=randomBytes(18).toString('base64url');
        execFileSync(php,['-r','require "app/bootstrap.php"; if(database()->query("SELECT DATABASE()")->fetchColumn()!==$argv[5])exit(2); (new UserController(database()))->create(new UserModel($argv[1],$argv[2],$argv[3],$argv[4]));',
            name,email,role==='admin'?'admin':'user',password,db],{env:{...process.env,AGRIGREEN_DSN:dsn}});
        people[role]={browser:new Visitor(),email,password};
    }
    const {owner,buyer,admin}=people;
    await owner.browser.login(owner.email,owner.password);
    const getToken=async (browser)=> (await browser.request('residus')).text.match(/data-residus-write>\s*<input type="hidden" name="csrf" value="([a-f0-9]{64})"/)[1];
    const ownerToken=await getToken(owner.browser);
    const title='QR Test '+suffix;
    await owner.browser.request('residus',303,{csrf:ownerToken,action:'create',titre:title,type:'Paille',localisation:'Sfax',quantite:'1000',unite:'kg',description:'Paille propre'});
    const fragment=await owner.browser.request('residus&format=fragment&titre='+encodeURIComponent(title));
    const id=fragment.text.match(/page=residus&amp;id=(\d+)/)[1];
    const qr='residu-affiche&id='+id;
    const published='residu-public&id='+id;
    const png=await owner.browser.request(qr+'&format=png&download=1');
    assert.equal(png.headers.get('content-type'),'image/png');
    assert.match(png.headers.get('content-disposition'),/attachment/);
    assert.equal(png.bytes.subarray(1,4).toString(),'PNG');
    const page=await owner.browser.request(qr);
    assert.ok(page.text.includes(expectedOrigin+'/index.php?page=residu-public&amp;id='));
    assert.equal(decodeGeneratedPng(png.bytes),expectedOrigin+'/index.php?page=residu-public&id='+id);
    const csrf=page.text.match(/data-poster-options>\s*<input type="hidden" name="csrf" value="([a-f0-9]{64})"/)[1];
    const formats={A4:[210,297],A3:[297,420],A2:[420,594]};
    const options={csrf,papier:'A4',orientation:'portrait',modele:'nature',couleur:'foret',illustration:'type',taille:'75',quantite:'1',description:'1',titre:'Campagne de validation',disposition:'gauche'};
    await owner.browser.request(qr,403,{...options,csrf:'invalid'});
    await owner.browser.request(qr,422,{...options,taille:'76'});
    if(out){fs.mkdirSync(out,{recursive:true});fs.writeFileSync(path.join(out,'qr-residu.png'),png.bytes);}
    for(const [index,[papier,mm]] of Object.entries(formats).entries()){
        for(const orientation of ['portrait','paysage']){
            const model=['nature','pro','publicite'][index];
            const res=await owner.browser.request(qr,200,{...options,papier,orientation,modele:model});
            assert.equal(res.headers.get('content-type'),'application/pdf');
            const dimensions=res.text.match(/\/MediaBox \[0 0 ([\d.]+) ([\d.]+)\]/).slice(1).map(Number);
            const [w,h]=orientation==='portrait'?mm:[mm[1],mm[0]];
            assert.ok(Math.abs(dimensions[0]-w*72/25.4)<0.00001 && Math.abs(dimensions[1]-h*72/25.4)<0.00001);
            assert.match(res.text,/\/Count 1/);
            assert.match(res.text,/Paille propre/);
            const printedText = [...res.text.matchAll(/Td \(([^)]*)\) Tj/g)].map(match => match[1]).join(' ');
            assert.ok(printedText.includes('Campagne de validation'));
            assert.match(res.text,/1000\.00 kg/);
            if(out) fs.writeFileSync(path.join(out,papier+'-'+orientation+'.pdf'),res.bytes);
        }
    }
    const visitor=buyer.browser;
    const publicPage=await visitor.request(published);
    assert.match(publicPage.text,/Paille propre/);
    assert.doesNotMatch(publicPage.text,new RegExp(owner.email));
    await visitor.request(published);
    const login=await visitor.login(buyer.email,buyer.password);
    assert.match(login.headers.get('location'),new RegExp('residu-public&id='+id+'$'));
    await visitor.request(qr,404);
    const token=await getToken(visitor);
    const demand=async quantite => visitor.request('residus',303,{csrf:token,action:'request',id,quantite,message:'Test QR'});
    const accept=async (status=303)=> {
        const html=(await owner.browser.request('residus')).text;
        const link=html.match(/name="action" value="accept">\s*<input type="hidden" name="id" value="(\d+)"/)[1];
        await owner.browser.request('residus',status,{csrf:ownerToken,action:'accept',id:link});
        return link;
    };
    await demand('700');
    const first=await accept();
    await owner.browser.request('residus',422,{csrf:ownerToken,action:'accept',id:first});
    assert.equal(JSON.parse((await visitor.request(published+'&format=json')).text).stock,'300.00');
    await visitor.request('residus',422,{csrf:token,action:'request',id,quantite:'301',message:'Trop'});
    assert.ok((await owner.browser.request(qr+'&format=png')).bytes.equals(png.bytes), 'QR changed after acceptance');
    await demand('300');
    await accept();
    const closed=JSON.parse((await visitor.request(published+'&format=json')).text);
    assert.equal(closed.stock,'0.00');
    assert.equal(closed.statut,'Fermée');
    assert.match((await visitor.request(published)).text,/ne reçoit plus de demandes/);
    assert.ok((await owner.browser.request(qr+'&format=png')).bytes.equals(png.bytes), 'QR changed after closure');
    await admin.browser.login(admin.email,admin.password);
    const report=(await admin.browser.request('admin-residus-qr&id='+id)).text;
    assert.match(report,/100 %/);
    assert.match(report,/Visites QR<\/span><strong>1<\/strong>/);
    assert.match(report,/Demandes attribuées au QR<\/span><strong>2<\/strong>/);
    assert.match(report,/Demandes acceptées<\/span><strong>2<\/strong>/);
    for(const papier of Object.keys(formats)) assert.match(report,new RegExp(papier+' · 2'));
    await visitor.request('admin-residus-qr',403);
    console.log('Stock 1000 → 300 → 0, QR stable, retour login, attribution, droits et 6 PDF OK. Annonce '+id);
}
run().catch(error=>{console.error(error);process.exitCode=1;});
