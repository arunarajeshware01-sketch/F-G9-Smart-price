// PriceSmart - Deals page: top-discount products across every category, each with a
// small illustrative bonus perk. This is a sample/demo feature — the perks are not real
// offers, just a bit of promotional flavor consistent with the fictional sample data
// used across the rest of this project.

const CATEGORY_PERKS = {
  Mobiles: "+ Free screen protector",
  Laptops: "+ Free laptop sleeve",
  Headphones: "+ Free carry case",
  Smartwatch: "+ Free extra strap",
  Tablets: "+ Free stylus pen",
  Speakers: "+ Free travel pouch"
};

function skeletonGrid(count = 8) {
  return Array.from({ length: count }).map(() => `
    <div class="skeleton-card">
      <div class="skeleton-block thumb-sk"></div>
      <div class="skeleton-block line-sk"></div>
      <div class="skeleton-block line-sk short"></div>
    </div>
  `).join("");
}

function sparklineSvg(prices, direction) {
  if (!prices || prices.length < 2) return "";
  const w = 70, h = 24;
  const min = Math.min(...prices), max = Math.max(...prices);
  const range = max - min || 1;
  const step = w / (prices.length - 1);
  const points = prices.map((p, i) => `${(i * step).toFixed(1)},${(h - ((p - min) / range) * h).toFixed(1)}`).join(" ");
  const color = direction === "down" ? "#16a34a" : direction === "up" ? "#dc2626" : "#94a3b8";
  return `<svg class="sparkline" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">
    <polyline points="${points}" fill="none" stroke="${color}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>`;
}

function trendBadge(p) {
  if (!p.trend_percent || p.trend_direction === "flat") {
    return `<span class="trend-flat">Steady over 30 days</span>`;
  }
  const isDown = p.trend_direction === "down";
  const arrow = isDown ? "↓" : "↑";
  const cls = isDown ? "trend-down" : "trend-up";
  const pct = Math.abs(p.trend_percent);
  return `<span class="${cls}">${arrow}${pct}% in 30 days</span>`;
}

async function loadDeals() {
  const grid = document.getElementById("deals-grid");
  grid.innerHTML = skeletonGrid(12);

  try {
    const data = await apiGet("products.php");
    const topDeals = (data.products || [])
      .filter(p => p.discount_percent > 0)
      .sort((a, b) => b.discount_percent - a.discount_percent)
      .slice(0, 12);

    if (topDeals.length === 0) {
      grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">No deals to show right now.</div>`;
      return;
    }

    grid.innerHTML = topDeals.map(p => `
      <a class="product-card" href="product.html?id=${p.id}">
        <div class="thumb">
          <span class="discount-flag">${p.discount_percent}% OFF</span>
          <img src="${p.image_url}" alt="${p.name}" />
        </div>
        <div class="body">
          <span class="category-tag">${p.category}</span>
          <h3>${p.name}</h3>
          <span class="rating"><b>★ ${p.rating.toFixed(1)}</b> rating</span>
          <div class="price-row">
            <span class="price">${formatINR(p.lowest_price)}</span>
            ${p.original_price && p.original_price > p.lowest_price
              ? `<span class="original">${formatINR(p.original_price)}</span>` : ""}
          </div>
          <div class="card-footer-row">
            <span class="badge-lowest">Lowest on ${p.lowest_store}</span>
          </div>
          <div class="trend-row">
            ${sparklineSvg(p.history, p.trend_direction)}
            ${trendBadge(p)}
          </div>
          <div class="deal-perk">${CATEGORY_PERKS[p.category] || "+ Free premium support"}</div>
        </div>
      </a>
    `).join("");
  } catch (e) {
    grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">Could not load deals: ${e.message}</div>`;
  }
}

loadDeals();
