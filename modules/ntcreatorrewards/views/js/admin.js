(function(){
  var viewport=document.querySelector('meta[name="viewport"]');
  if(!viewport){viewport=document.createElement('meta');viewport.name='viewport';document.head.appendChild(viewport);}
  viewport.setAttribute('content','width=device-width, initial-scale=1, viewport-fit=cover');
})();
