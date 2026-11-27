(function(){'use strict';
 function fallback(image){if(!image.matches('.wp-seed-event-visuals__image'))return;var item=image.closest('.wp-seed-event-visuals__item');if(!item||item.dataset.wpSeedMediaUnavailable==='1')return;item.dataset.wpSeedMediaUnavailable='1';var text=document.createElement('p');text.className='wp-seed-event-media-unavailable';text.setAttribute('role','status');text.textContent='Visuel temporairement indisponible.';item.replaceChildren(text);}
 document.addEventListener('error',function(event){if(event.target instanceof HTMLImageElement)fallback(event.target);},true);
 function scan(){document.querySelectorAll('.wp-seed-event-visuals__image').forEach(function(image){if(image.complete&&image.naturalWidth===0&&image.currentSrc)fallback(image);});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',scan,{once:true});else scan();
}());
