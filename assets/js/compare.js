// PriceSmart - Compare page: fetches full detail for each product id in the URL
// (?ids=1,4,7) and renders a side-by-side table. No new backend endpoint needed —
// reuses product_detail.php once per id.

const compareRoot = document.getElementById("compare-root");

function lowestOf(prices) {
  if (!prices || prices.length === 0) return null;
  return prices.reduce((min, p) => (p.price < min ? p.price : min), prices[0].price);
}

async function loadCompare() {
  const ids = new URLSearchParams(window.location.search).get("ids");
  if (!ids) {
    compareRoot.innerHTML = `<div class="empty-state">No products selected to compare. <a href="index.html">Browse products</a></div>`;
    return;
  }

  const idList = ids.split(",").map(Number).filter(n => n > 0).slice(0, 4);
  if (idList.length < 2) {
    compareRoot.innerHTML = `<div class="empty-state">Select at least 2 products to compare. <a href="index.html">Browse products</a></div>`;
    return;
  }

  try {
    const results = await Promise.all(idList.map(id => apiGet(`product_detail.php?id=${id}`)));

    compareRoot.innerHTML = `
      <div class="compare-table-wrap">
        <table class="comparison compare-table">
          <thead>
            <tr>
              <th>&nbsp;</th>
              ${results.map(r => `<th><a href="product.html?id=${r.product.id}">${r.product.name}</a></th>`).join("")}
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Image</td>
              ${results.map(r => `<td><img src="${r.product.image_url}" alt="${r.product.name}" class="compare-thumb" /></td>`).join("")}
            </tr>
            <tr>
              <td>Category</td>
              ${results.map(r => `<td>${r.product.category}</td>`).join("")}
            </tr>
            <tr>
              <td>Rating</td>
              ${results.map(r => `<td>★ ${r.product.rating.toFixed(1)}</td>`).join("")}
            </tr>
            <tr>
              <td>Lowest price</td>
              ${results.map(r => {
                const lowest = lowestOf(r.prices);
                const isBest = lowest === Math.min(...results.map(x => lowestOf(x.prices)));
                return `<td class="${isBest ? "compare-best" : ""}">${formatINR(lowest)}${isBest ? ' <span class="badge-lowest">Best</span>' : ""}</td>`;
              }).join("")}
            </tr>
            <tr>
              <td>Amazon</td>
              ${results.map(r => `<td>${formatINR(r.prices.find(p => p.store === "Amazon")?.price)}</td>`).join("")}
            </tr>
            <tr>
              <td>Flipkart</td>
              ${results.map(r => `<td>${formatINR(r.prices.find(p => p.store === "Flipkart")?.price)}</td>`).join("")}
            </tr>
            <tr>
              <td>Croma</td>
              ${results.map(r => `<td>${formatINR(r.prices.find(p => p.store === "Croma")?.price)}</td>`).join("")}
            </tr>
            <tr>
              <td>Specs</td>
              ${results.map(r => `<td class="compare-specs">${r.product.specs}</td>`).join("")}
            </tr>
          </tbody>
        </table>
      </div>
    `;
  } catch (e) {
    compareRoot.innerHTML = `<div class="empty-state">Could not load comparison: ${e.message}</div>`;
  }
}

loadCompare();
