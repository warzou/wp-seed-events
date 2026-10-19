const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {execFileSync}=require('node:child_process'),{JSDOM}=require('jsdom');
const fixture=JSON.parse(execFileSync(process.env.PHP_BINARY||'php',[path.join(__dirname,'social-share-metadata-harness.php')],{encoding:'utf8'}));
const script=fs.readFileSync(path.join(__dirname,'../includes/public/event-share.js'),'utf8');
for(const [html,text] of [[fixture.share_html,'Résumé API.'],[fixture.no_description_html,null],[fixture.no_image_html,'Résumé API.']]){
 const dom=new JSDOM(html,{url:'https://example.test',runScripts:'outside-only'});let captured;
 dom.window.isSecureContext=true;dom.window.navigator.share=data=>{captured=JSON.parse(JSON.stringify(data));return Promise.resolve();};
 dom.window.eval(script);dom.window.document.querySelector('[data-wp-seed-event-share-native]').click();
 const expected={title:'Concert & rencontre',url:'https://example.test/event/1/'};if(text)expected.text=text;
 assert.deepEqual(captured,expected);assert.equal('files' in captured,false);
 const mail=new URL(dom.window.document.querySelector('a').href);assert.ok(mail.searchParams.get('body').endsWith(expected.url));if(text)assert.ok(mail.searchParams.get('body').includes(text));
 dom.window.close();
}
console.log(`Simplified social sharing: ${fixture.checks} PHP assertions, native payload with/without description and flyer, no files, email PASS`);
