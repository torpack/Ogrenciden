// Öğrenciden · Sıvı cam (liquid glass) mercek
// Bir 2D canvas'ta çizilen sahneyi doku olarak alır ve üstüne, kenarlarında ışığı kıran
// yuvarlatılmış bir cam mercek çizer. "Liquid glass lab" deneyindeki shader'ın sadeleştirilmiş hâli.
//
//   const cam = Cam.olustur(glCanvas, kaynakCanvas);   // WebGL yoksa null döner
//   cam.dokuGuncelle();                                // kaynak canvas yeniden çizildiğinde
//   cam.ciz({ x, y, w, h, r, ... });                    // x,y merkez; ölçüler CSS pikseli
//   Seçenekler: kirilma, kenar, renk (renk ayrışması), buz, parlama, ton + tonRengi [r,g,b], golge, koyuKenar
(function () {
    'use strict';

    const VS = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
    const FS = `precision highp float;
uniform sampler2D uTex,uSoft;uniform vec2 uRes,uC,uHalf;
uniform float uR,uBezel,uRef,uCh,uFrost,uSpec,uTint,uDpr,uShadow,uRim;
uniform vec3 uTintCol;
float sdf(vec2 p){vec2 q=abs(p)-uHalf+uR;return min(max(q.x,q.y),0.)+length(max(q,0.))-uR;}
vec3 net(vec2 px){return texture2D(uTex,px/uRes).rgb;}
// Buzlu görüntü: küçültülüp bulanıklaştırılmış ikinci dokudan, yumuşak 5 nokta (çift görüntü yapmaz)
vec3 buzlu(vec2 px){
  vec2 uv=px/uRes;vec2 o=vec2(uFrost)/uRes;
  return (texture2D(uSoft,uv)*.36+(texture2D(uSoft,uv+vec2(o.x,o.y))+texture2D(uSoft,uv+vec2(-o.x,o.y))+texture2D(uSoft,uv+vec2(o.x,-o.y))+texture2D(uSoft,uv-o))*.16).rgb;
}
vec3 karisik(vec2 px,float k){return mix(buzlu(px),net(px),k);}
void main(){
  vec2 p=gl_FragCoord.xy;
  vec2 lp=p-uC;
  float d=sdf(lp);
  float a=clamp(.5-d,0.,1.);
  float sh=0.;
  if(d>-1.){float ds=sdf(lp+vec2(0.,20.*uDpr));sh=uShadow*exp(-max(ds,0.)/(30.*uDpr));}
  if(a<=0.){if(sh<.004)discard;gl_FragColor=vec4(0.,0.,0.,sh);return;}
  float e=uDpr;
  vec2 g=vec2(sdf(lp+vec2(e,0.))-sdf(lp-vec2(e,0.)),sdf(lp+vec2(0.,e))-sdf(lp-vec2(0.,e)));
  vec2 n=g/(length(g)+1e-5);
  float t=max(-d,0.);
  float x=clamp(1.-t/uBezel,0.,1.);               // 0 iç, 1 dış kenar
  float mag=uRef*(1.-sqrt(max(1.-x*x,0.)));       // dairesel kenar profili: kenarda güçlü kırılma
  vec2 dir=n*mag;                                 // dışarı doğru örnekle: kubbe mercek gibi kenarı sıkıştırır
  float k=smoothstep(.05,.6,x);                   // kenar bandı net, orta buzlu
  vec3 col=vec3(karisik(p+dir*(1.+uCh),k).r, karisik(p+dir,k).g, karisik(p+dir*(1.-uCh),k).b);
  col=col*1.03+.02;
  col=mix(col,uTintCol,uTint*(1.-x*.9));          // ton ortada, kenarda neredeyse yok
  // Işık: üst-sol güçlü, alt-sağ yansıma; kenara yakın parlak ince çizgi
  vec2 L=normalize(vec2(-.5,.86));
  float yuz=pow(x,2.2);
  float spec=(pow(max(dot(n,L),0.),2.)+.55*pow(max(dot(n,-L),0.),2.))*yuz*uSpec;
  float cizgi=smoothstep(2.2*uDpr,0.,t)*(.35+.65*abs(dot(n,L)))*uSpec;
  float icCizgi=exp(-pow((t-3.5*uDpr)/(1.6*uDpr),2.))*.18*uSpec;
  float koyu=smoothstep(uBezel*.35,0.,t)*(1.-abs(dot(n,L)))*uRim;  // yanlarda hafif koyu kırılma
  col=clamp(col+spec*.7+cizgi*.8+icCizgi-koyu,0.,1.);
  gl_FragColor=vec4(col*a,a)+vec4(0.,0.,0.,sh*(1.-a));
}`;

    function olustur(glCanvas, kaynak) {
        const gl = glCanvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false });
        if (!gl) return null;

        const derle = (tur, kod) => {
            const s = gl.createShader(tur);
            gl.shaderSource(s, kod);
            gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s) || 'shader');
            return s;
        };
        let prog;
        try {
            prog = gl.createProgram();
            gl.attachShader(prog, derle(gl.VERTEX_SHADER, VS));
            gl.attachShader(prog, derle(gl.FRAGMENT_SHADER, FS));
            gl.linkProgram(prog);
            if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return null;
        } catch (e) {
            console.warn('Cam efekti devre dışı:', e);
            return null;
        }
        gl.useProgram(prog);

        const buf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const loc = gl.getAttribLocation(prog, 'p');
        gl.enableVertexAttribArray(loc);
        gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

        const U = {};
        ['uTex', 'uSoft', 'uRes', 'uC', 'uHalf', 'uR', 'uBezel', 'uRef', 'uCh', 'uFrost', 'uSpec', 'uTint', 'uDpr', 'uShadow', 'uRim', 'uTintCol']
            .forEach(k => { U[k] = gl.getUniformLocation(prog, k); });

        const doku = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, doku);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
        gl.uniform1i(U.uTex, 0);

        // Buzlu görüntü için küçük, bulanık kopya (her karede ucuz)
        const kucuk = document.createElement('canvas');
        const kctx = kucuk.getContext('2d');
        const yumusak = gl.createTexture();
        gl.activeTexture(gl.TEXTURE1);
        gl.bindTexture(gl.TEXTURE_2D, yumusak);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.uniform1i(U.uSoft, 1);
        gl.activeTexture(gl.TEXTURE0);

        return {
            boyutla() { gl.viewport(0, 0, glCanvas.width, glCanvas.height); },
            dokuGuncelle() {
                gl.activeTexture(gl.TEXTURE0);
                gl.bindTexture(gl.TEXTURE_2D, doku);
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, kaynak);

                const kw = Math.max(1, Math.round(kaynak.width / 6)), kh = Math.max(1, Math.round(kaynak.height / 6));
                if (kucuk.width !== kw || kucuk.height !== kh) { kucuk.width = kw; kucuk.height = kh; }
                kctx.filter = 'blur(2px)';
                kctx.imageSmoothingQuality = 'high';
                kctx.drawImage(kaynak, 0, 0, kw, kh);
                kctx.filter = 'none';
                gl.activeTexture(gl.TEXTURE1);
                gl.bindTexture(gl.TEXTURE_2D, yumusak);
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, kucuk);
                gl.activeTexture(gl.TEXTURE0);
            },
            ciz(o) {
                const d = o.dpr || 1, H = glCanvas.height / d;
                const kisa = Math.min(o.w, o.h);
                gl.clearColor(0, 0, 0, 0);
                gl.clear(gl.COLOR_BUFFER_BIT);
                gl.uniform2f(U.uRes, kaynak.width, kaynak.height);
                gl.uniform2f(U.uC, o.x * d, (H - o.y) * d);
                gl.uniform2f(U.uHalf, o.w / 2 * d, o.h / 2 * d);
                gl.uniform1f(U.uR, Math.max(Math.min(o.r, kisa / 2), .5) * d);
                gl.uniform1f(U.uBezel, Math.min(o.kenar ?? 40, kisa / 2) * d);
                gl.uniform1f(U.uRef, (o.kirilma ?? 45) * d);
                gl.uniform1f(U.uCh, (o.renk ?? .3) * .5);
                gl.uniform1f(U.uFrost, (o.buz ?? 0) * d);
                gl.uniform1f(U.uSpec, o.parlama ?? .6);
                gl.uniform1f(U.uTint, o.ton ?? 0);
                gl.uniform1f(U.uDpr, d);
                gl.uniform1f(U.uShadow, o.golge ?? .45);
                gl.uniform1f(U.uRim, o.koyuKenar ?? 0);
                const tc = o.tonRengi || [.03, .03, .04];
                gl.uniform3f(U.uTintCol, tc[0], tc[1], tc[2]);
                gl.drawArrays(gl.TRIANGLES, 0, 3);
            },
        };
    }

    window.Cam = { olustur };
})();
