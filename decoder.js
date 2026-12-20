'use strict';
importScripts('libheif-bundle.js');
self.onmessage = async ({data:{file,limit}})=>{
 try {
  const api = await libheif();
  const images = new api.HeifDecoder().decode(new Uint8Array(await file.arrayBuffer()));
  const photo = images.find(i=>i.is_primary()) || images[0];
  const width = photo.get_width(), height = photo.get_height();
  if(width<=0 || height<=0 || width*height>limit || Math.max(width,height)>16384) {
   postMessage({error:'pixels'});
   return;
  }
  const rgba = new ImageData(width,height);
  photo.display(rgba,async result=>{
   try {
    if(!result) throw Error();
    const bitmap = await createImageBitmap(result);
    postMessage({bitmap},[bitmap]);
   } catch { postMessage({error:'decode'}); }
  });
 } catch { postMessage({error:'decode'}); }
};
