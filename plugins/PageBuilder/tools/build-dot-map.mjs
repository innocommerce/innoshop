/**
 * build-dot-map.mjs — 生成成品区块包的世界点阵地图资产
 *
 * 用法:
 *   node tools/build-dot-map.mjs [--out=Public/images/front/world-dots.svg]
 *
 * 数据源: Natural Earth 110m 陆地轮廓（公开领域，经 world-atlas 打包的 TopoJSON）
 *   https://unpkg.com/world-atlas@2.0.2/land-110m.json
 * 下载后缓存到 tools/cache/land-110m.json（不入库，重跑时优先读缓存，离线可复现）。
 *
 * 产出: 等距圆柱投影（equirectangular）的圆点阵 SVG。
 *   - 坐标系 1440×720（经度 -180..180 → x 0..1440，纬度 90..-90 → y 0..720）
 *     与 Support/GeoCities::project() 严格一致 —— 弧线端点能落在地图上的同一位置。
 *   - 栅格 3°×3°：陆地格心画一个圆点（stroke-linecap:round 的零长线段 = 圆点），
 *     一个 <path> 装下全部圆点，比逐个 <circle> 小一个数量级。
 *   - 点用黑色不透明描边：作为 CSS mask-image 时按 alpha 取形，配 background 取色。
 *
 * 手动改了格子密度 / 视图大小，改这里的 GRID / VIEW 常量后重跑即可。
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '..');

const VIEW_W = 1440;
const VIEW_H = 720;
const GRID_COLS = 120;   // 3° 一格
const GRID_ROWS = 60;    // 3° 一格
const DOT_R = 4;         // 圆点半径（px，落在 12px 格内）
const SOURCE_URL = 'https://unpkg.com/world-atlas@2.0.2/land-110m.json';
const CACHE_DIR = path.join(HERE, 'cache');
const CACHE_FILE = path.join(CACHE_DIR, 'land-110m.json');

const outArg = process.argv.find((a) => a.startsWith('--out='));
const OUT = path.resolve(ROOT, outArg ? outArg.slice(6) : 'Public/images/front/world-dots.svg');

/**
 * 下载陆地数据（优先缓存）。
 */
async function loadTopology() {
  if (fs.existsSync(CACHE_FILE)) {
    return JSON.parse(fs.readFileSync(CACHE_FILE, 'utf8'));
  }

  const res = await fetch(SOURCE_URL);
  if (!res.ok) {
    throw new Error(`下载失败: ${SOURCE_URL} → HTTP ${res.status}`);
  }

  const text = await res.text();
  fs.mkdirSync(CACHE_DIR, { recursive: true });
  fs.writeFileSync(CACHE_FILE, text, 'utf8');
  console.log(`已下载并缓存: ${CACHE_FILE}`);

  return JSON.parse(text);
}

/**
 * 解 TopoJSON 的弧段（delta 编码 + 量化变换）。
 */
function decodeArc(topology, index) {
  // 量化过的 TopoJSON 把 scale/translate 放在 transform 里
  const { scale: [sx, sy], translate: [tx, ty] } = topology.transform;
  let x = 0;
  let y = 0;

  return topology.arcs[index].map(([dx, dy]) => {
    x += dx;
    y += dy;
    return [x * sx + tx, y * sy + ty];
  });
}

/**
 * 一条环的坐标序列（负索引 = 反向弧）。
 */
function decodeRing(topology, indices) {
  const points = [];

  for (const index of indices) {
    const reversed = index < 0;
    const arc = decodeArc(topology, reversed ? ~index : index);

    if (reversed) {
      arc.reverse();
    }

    for (const point of arc) {
      points.push(point);
    }
  }

  return points;
}

/**
 * 取出所有陆地多边形（每个多边形 = 若干环：外环 + 内环）。
 */
function landPolygons(topology) {
  const object = topology.objects.land;
  const polygons = [];

  // land-110m 是 GeometryCollection：里面每个 geometry 是一个 MultiPolygon
  const geometries = object.type === 'GeometryCollection'
    ? object.geometries
    : [object];

  for (const geometry of geometries) {
    const polygonArcs = geometry.type === 'MultiPolygon'
      ? geometry.arcs
      : [geometry.arcs];

    for (const arcs of polygonArcs) {
      const rings = arcs.map((ringIndices) => decodeRing(topology, ringIndices));
      polygons.push(rings);
    }
  }

  return polygons;
}

/**
 * 射线法判断点是否落在多边形内（外环在内环外即命中）。
 */
function pointInPolygon(rings, lon, lat) {
  let inside = false;

  for (const ring of rings) {
    let ringInside = false;

    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const [xi, yi] = ring[i];
      const [xj, yj] = ring[j];
      const intersects = ((yi > lat) !== (yj > lat))
        && (lon < ((xj - xi) * (lat - yi)) / (yj - yi) + xi);

      if (intersects) {
        ringInside = !ringInside;
      }
    }

    if (ringInside) {
      inside = !inside;
    }
  }

  return inside;
}

/**
 * 点是否落在任何一块陆地上。
 */
function pointInLand(polygons, lon, lat) {
  for (const rings of polygons) {
    if (pointInPolygon(rings, lon, lat)) {
      return true;
    }
  }

  return false;
}

const topology = await loadTopology();
const polygons = landPolygons(topology);

const cellW = VIEW_W / GRID_COLS;
const cellH = VIEW_H / GRID_ROWS;
const commands = [];

let landCells = 0;

for (let row = 0; row < GRID_ROWS; row++) {
  for (let col = 0; col < GRID_COLS; col++) {
    const lon = -180 + (col + 0.5) * (360 / GRID_COLS);
    const lat = 90 - (row + 0.5) * (180 / GRID_ROWS);

    if (!pointInLand(polygons, lon, lat)) {
      continue;
    }

    landCells++;

    const x = (col + 0.5) * cellW;
    const y = (row + 0.5) * cellH;

    // 零长线段 + round linecap = 一个圆点
    commands.push(`M${x.toFixed(1)} ${y.toFixed(1)}h.01`);
  }
}

const svg = `<?xml version="1.0" encoding="UTF-8"?>
<!-- 世界点阵地图 —— 由 tools/build-dot-map.mjs 生成（Natural Earth 110m 陆地轮廓，公开领域）。
     坐标系 1440×720，与 Support/GeoCities::project() 一致；勿手改，手改请改脚本重跑。 -->
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${VIEW_W} ${VIEW_H}" width="${VIEW_W}" height="${VIEW_H}">
  <path d="${commands.join('')}" fill="none" stroke="#000" stroke-width="${DOT_R * 2}" stroke-linecap="round"/>
</svg>
`;

fs.mkdirSync(path.dirname(OUT), { recursive: true });
fs.writeFileSync(OUT, svg, 'utf8');

console.log(`陆地格: ${landCells} / ${GRID_COLS * GRID_ROWS}`);
console.log(`已生成: ${OUT} (${(Buffer.byteLength(svg) / 1024).toFixed(1)} KB)`);
