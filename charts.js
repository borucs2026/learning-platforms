// Tiny chart library (no downloads needed, works offline). Draws SVG charts into <div class="chart" data-type data-labels data-values>.
// Types: bar (vertical), hbar (horizontal), doughnut, line.
(function(){
  var NS='http://www.w3.org/2000/svg';
  var COLORS=['#186a4c','#c9a227','#3f8fb5','#b43d3d','#7a5cc2','#e07b39','#4aa37b','#8a8f3c','#c2578f','#5b6b73'];
  var GRID='#e3e8e1',MUTED='#66756e',INK='#142a25';
  function el(name,attrs,text){var e=document.createElementNS(NS,name);for(var k in attrs)e.setAttribute(k,attrs[k]);if(text!=null)e.textContent=text;return e;}
  function tip(e,text){e.appendChild(el('title',{},text));return e;}
  function short(s,n){s=String(s);return s.length>n?s.slice(0,n-1)+'…':s;}
  function svg(w,h){return el('svg',{viewBox:'0 0 '+w+' '+h,'class':'chart-svg',role:'img','font-family':'DM Sans, Arial, sans-serif'});}
  function niceMax(m){if(m<=4)return 4;var p=Math.pow(10,Math.floor(Math.log(m)/Math.LN10)),n=m/p,k=n<=1?1:n<=2?2:n<=5?5:10;return k*p;}
  function sum(a){return a.reduce(function(x,y){return x+y;},0);}

  function bar(box,labels,values){
    var W=640,H=300,L=44,R=10,T=16,B=80,max=niceMax(Math.max.apply(null,values)),s=svg(W,H);
    for(var i=0;i<=4;i++){var y=T+(H-T-B)*(1-i/4);s.appendChild(el('line',{x1:L,x2:W-R,y1:y,y2:y,stroke:GRID}));s.appendChild(el('text',{x:L-6,y:y+4,'text-anchor':'end','font-size':11,fill:MUTED},Math.round(max*i/4*10)/10));}
    var n=values.length,slot=(W-L-R)/n,bw=Math.min(48,slot*0.62);
    values.forEach(function(v,i){
      var h=(H-T-B)*v/max,x=L+slot*i+(slot-bw)/2,y=H-B-h,cx=x+bw/2;
      s.appendChild(tip(el('rect',{x:x,y:y,width:bw,height:Math.max(h,0),rx:5,fill:COLORS[0]}),labels[i]+': '+v));
      s.appendChild(el('text',{x:cx,y:y-5,'text-anchor':'middle','font-size':11,'font-weight':700,fill:INK},v));
      s.appendChild(el('text',{x:cx,y:H-B+16,'text-anchor':'end','font-size':11,fill:MUTED,transform:'rotate(-30 '+cx+' '+(H-B+16)+')'},short(labels[i],16)));
    });
    box.appendChild(s);
  }
  function hbar(box,labels,values){
    var n=values.length,row=30,L=175,R=44,T=6,W=640,H=T+n*row+6,max=Math.max.apply(null,values),s=svg(W,H);
    values.forEach(function(v,i){
      var y=T+i*row,w=(W-L-R)*v/max;
      s.appendChild(el('text',{x:L-8,y:y+row/2+4,'text-anchor':'end','font-size':12,fill:INK},short(labels[i],26)));
      s.appendChild(tip(el('rect',{x:L,y:y+4,width:Math.max(w,2),height:row-9,rx:5,fill:COLORS[i%COLORS.length]}),labels[i]+': '+v));
      s.appendChild(el('text',{x:L+w+6,y:y+row/2+4,'font-size':12,'font-weight':700,fill:INK},v));
    });
    box.appendChild(s);
  }
  function doughnut(box,labels,values){
    var total=sum(values),n=values.length,W=460,H=Math.max(230,40+n*24),cx=115,cy=H/2,r=80,sw=34,C=2*Math.PI*r,off=0,s=svg(W,H);
    values.forEach(function(v,i){
      if(!v)return;var len=C*v/total;
      s.appendChild(tip(el('circle',{cx:cx,cy:cy,r:r,fill:'none',stroke:COLORS[i%COLORS.length],'stroke-width':sw,'stroke-dasharray':len+' '+(C-len),'stroke-dashoffset':-off,transform:'rotate(-90 '+cx+' '+cy+')'}),labels[i]+': '+v));
      off+=len;
    });
    s.appendChild(el('text',{x:cx,y:cy+4,'text-anchor':'middle','font-size':26,'font-weight':800,fill:INK},total));
    s.appendChild(el('text',{x:cx,y:cy+24,'text-anchor':'middle','font-size':11,fill:MUTED},'total'));
    var y0=cy-(n*24)/2+12;
    values.forEach(function(v,i){
      var y=y0+i*24;
      s.appendChild(el('rect',{x:235,y:y-10,width:13,height:13,rx:3,fill:COLORS[i%COLORS.length]}));
      s.appendChild(el('text',{x:256,y:y+1,'font-size':12,fill:INK},short(labels[i],18)+': '+v+' ('+Math.round(v/total*100)+'%)'));
    });
    box.appendChild(s);
  }
  function line(box,labels,values){
    var W=640,H=270,L=44,R=16,T=16,B=44,max=niceMax(Math.max.apply(null,values)),n=values.length,step=n>1?(W-L-R)/(n-1):0,s=svg(W,H),pts=[];
    for(var i=0;i<=4;i++){var y=T+(H-T-B)*(1-i/4);s.appendChild(el('line',{x1:L,x2:W-R,y1:y,y2:y,stroke:GRID}));s.appendChild(el('text',{x:L-6,y:y+4,'text-anchor':'end','font-size':11,fill:MUTED},Math.round(max*i/4*10)/10));}
    values.forEach(function(v,i){pts.push([L+step*i,T+(H-T-B)*(1-v/max)]);});
    var path=pts.map(function(p){return p[0]+','+p[1];}).join(' ');
    s.appendChild(el('polygon',{points:L+','+(H-B)+' '+path+' '+pts[n-1][0]+','+(H-B),fill:COLORS[0],'fill-opacity':0.12}));
    s.appendChild(el('polyline',{points:path,fill:'none',stroke:COLORS[0],'stroke-width':3,'stroke-linejoin':'round'}));
    var every=Math.ceil(n/7);
    values.forEach(function(v,i){
      s.appendChild(tip(el('circle',{cx:pts[i][0],cy:pts[i][1],r:4,fill:'#fff',stroke:COLORS[0],'stroke-width':2.5}),labels[i]+': '+v));
      if(i%every===0||i===n-1)s.appendChild(el('text',{x:pts[i][0],y:H-B+18,'text-anchor':'middle','font-size':11,fill:MUTED},labels[i]));
    });
    box.appendChild(s);
  }
  function render(box){
    var labels,values;
    try{labels=JSON.parse(box.dataset.labels||'[]');values=JSON.parse(box.dataset.values||'[]').map(Number);}catch(e){labels=[];values=[];}
    box.innerHTML='';
    if(!values.length||sum(values)===0){box.innerHTML='<p class="chart-empty">No data yet.</p>';return;}
    var f={bar:bar,hbar:hbar,doughnut:doughnut,line:line}[box.dataset.type]||bar;
    f(box,labels,values);
  }
  document.querySelectorAll('.chart[data-type]').forEach(render);
})();
