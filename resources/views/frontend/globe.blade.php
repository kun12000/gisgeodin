<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GEODIN GIS</title>
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600&display=swap">
<style>
:root{--bg:#07131f;--panel:#0e2031;--line:#23405a;--text:#e6eef5;--muted:#93a9bd;--accent:#f2b134}
*{box-sizing:border-box}
html,body,#map{margin:0;height:100%}
body{background:var(--bg);color:var(--text);font:14px/1.5 "IBM Plex Sans",system-ui,sans-serif}
aside{position:absolute;top:12px;left:12px;width:300px;max-height:calc(100% - 24px);overflow:auto;background:var(--panel);border:1px solid var(--line);border-radius:10px;z-index:2}
summary{padding:12px 16px;font-weight:600;font-size:16px;cursor:pointer}
section{padding:12px 16px;border-top:1px solid var(--line)}
h2{font-size:14px;margin:0 0 8px;color:var(--muted)}
label{display:flex;gap:8px;align-items:center;cursor:pointer}
input{accent-color:var(--accent)}
input[type=range]{width:100%}
select{width:100%;padding:6px;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:6px}
.layer{margin-bottom:12px}
.layer img{display:none;max-width:100%;background:#fff;border-radius:4px;padding:4px}
.layer.on img{display:block}
:focus-visible{outline:2px solid var(--accent)}
@media(max-width:600px){aside{top:auto;bottom:12px;right:12px;width:auto;max-height:55%}}
</style>
</head>
<body>
<div id="map"></div>
<aside>
  <details open>
    <summary>GEODIN GIS</summary>
    <section>
      <h2>Peta dasar</h2>
      <select id="base" aria-label="Peta dasar"><option value="dark">Gelap</option><option value="sat">Satelit</option></select>
      <label><input type="checkbox" id="terrain"> Terrain 3D</label>
    </section>
    <section>
      <h2>Layer</h2>
      @forelse(collect($layers)->groupBy(fn ($l) => $l['project'] ?: 'Lainnya') as $project => $group)
        <h2>{{ $project }}</h2>
        @foreach($group as $layer)
          <div class="layer" data-id="{{ $layer['id'] }}">
            <label><input type="checkbox"> {{ $layer['title'] }}</label>
            <input type="range" min="0" max="100" value="100" aria-label="Transparansi {{ $layer['title'] }}">
            <img alt="Legenda {{ $layer['title'] }}">
          </div>
        @endforeach
      @empty
        <p>Belum ada layer. Login atau cek koneksi GeoServer.</p>
      @endforelse
    </section>
  </details>
</aside>
<script src="https://unpkg.com/maplibre-gl@5.6.0/dist/maplibre-gl.js"></script>
<script>
const wms = @json(url('/api/map/wms-tile'));
const raster = (url, attribution) => ({type:'raster', tiles:[url], tileSize:256, attribution});
const map = new maplibregl.Map({
  container:'map', center:[117,-2], zoom:3.5, maxPitch:75,
  style:{
    version:8,
    projection:{type:'globe'},
    sources:{
      dark:raster('https://a.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}.png','© OpenStreetMap, © CARTO'),
      sat:raster('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}','© Esri'),
      dem:{type:'raster-dem', encoding:'terrarium', tileSize:256, maxzoom:15,
           tiles:['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png']}
    },
    layers:[
      {id:'dark', type:'raster', source:'dark'},
      {id:'sat', type:'raster', source:'sat', layout:{visibility:'none'}}
    ],
    sky:{'atmosphere-blend':['interpolate',['linear'],['zoom'],0,1,6,0]}
  }
});
map.addControl(new maplibregl.NavigationControl({visualizePitch:true}));
map.addControl(new maplibregl.ScaleControl(), 'bottom-right');

document.getElementById('base').onchange = e => ['dark','sat'].forEach(id =>
  map.setLayoutProperty(id, 'visibility', id === e.target.value ? 'visible' : 'none'));
document.getElementById('terrain').onchange = e => {
  map.setTerrain(e.target.checked ? {source:'dem', exaggeration:1.5} : null);
  map.easeTo({pitch: e.target.checked ? 60 : 0});
};

map.on('load', () => document.querySelectorAll('.layer').forEach(el => {
  const id = el.dataset.id, [check, range] = el.querySelectorAll('input');
  const update = () => {
    el.classList.toggle('on', check.checked);
    if (check.checked && !map.getLayer(id)) {
      const q = `?SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=${encodeURIComponent(id)}&STYLES=&FORMAT=image/png&TRANSPARENT=true&SRS=EPSG:3857&WIDTH=256&HEIGHT=256&BBOX={bbox-epsg-3857}`;
      map.addSource(id, raster(wms + q));
      map.addLayer({id, type:'raster', source:id});
      el.querySelector('img').src = `${wms}?SERVICE=WMS&VERSION=1.1.1&REQUEST=GetLegendGraphic&FORMAT=image/png&LAYER=${encodeURIComponent(id)}`;
    }
    if (map.getLayer(id)) {
      map.setLayoutProperty(id, 'visibility', check.checked ? 'visible' : 'none');
      map.setPaintProperty(id, 'raster-opacity', range.value / 100);
    }
  };
  check.onchange = range.oninput = update;
  update();
}));
</script>
</body>
</html>
