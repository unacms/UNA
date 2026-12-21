import { LAYOUT_SETTINGS_KEY, PERSISTED_PREFIX } from '../../../packages/app/lib/util/storage-keys.ts';

/**
 * Apply the device preference before the body paints. Leave System to the
 * media queries until Layout takes over. Only literal theme names enter the script.
 */
export function themePrepaint(defaultTheme: unknown): string {
    const fallback = defaultTheme === 'light' || defaultTheme === 'dark' ? defaultTheme : 'auto';
    return `(function(){
var t='${fallback}',d=document.documentElement;
try{
    var p=JSON.parse(localStorage.getItem('${PERSISTED_PREFIX}${LAYOUT_SETTINGS_KEY}')||'null');
    if(p && typeof p==='object') t=p.theme;
}catch(e){}
if(t==='light'||t==='dark'){
    d.setAttribute('theme',t);
    d.setAttribute('data-theme',t);
}
})()`;
}
