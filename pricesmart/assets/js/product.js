// PriceSmart - product detail page logic

const params = new URLSearchParams(window.location.search);
const productId = params.get("id");
const root = document.getElementById("product-detail-root");

let chartInstance = null;

function storeDotClass(store) {
  return store.toLowerCase(); // matches .store-dot.amazon / .flipkart / .croma
}

function storeRowsHtml(prices) {
  return prices.map(p => `
    <tr class="${p.is_lowest ? "lowest-row" : ""}">
      <td><span class="store-pill"><span class="store-dot ${storeDotClass(p.store)}"></span>${p.store}</span></td>
      <td>${formatINR(p.price)} ${p.is_lowest ? '<span class="badge-lowest">Lowest</span>' : ""}</td>
      <td>${formatINR(p.original_price)}</td>
    </tr>
  `).join("");
}

function recordRecentlyViewed(product) {
  let recent = [];
  try {
    recent = JSON.parse(localStorage.getItem("pricesmart_recent") || "[]");
  } catch {
    recent = [];
  }
  recent = recent.filter(item => item.id !== product.id);
  recent.unshift({ id: product.id, name: product.name, image_url: product.image_url });
  recent = recent.slice(0, 8);
  localStorage.setItem("pricesmart_recent", JSON.stringify(recent));
}

async function loadProduct() {
  if (!productId) {
    root.innerHTML = `<div class="empty-state">No product selected.</div>`;
    return;
  }

  try {
    const detail = await apiGet(`product_detail.php?id=${productId}`);
    const p = detail.product;
    recordRecentlyViewed(p);

    root.innerHTML = `
      <div class="product-detail">
        <div class="detail-image-card">
          <img src="${p.image_url}" alt="${p.name}" />
        </div>
        <div>
          <span class="detail-category">${p.category}</span>
          <h1 class="detail-title">${p.name}</h1>
          <div class="detail-rating"><b>★ ${p.rating.toFixed(1)}</b> average rating</div>
          <p class="detail-specs">${p.specs}</p>

          <button class="btn ${detail.on_wishlist ? 'btn-danger' : 'btn-outline'}" id="wishlist-btn">
            ${detail.on_wishlist ? '♥ Remove from Wishlist' : '♡ Add to Wishlist'}
          </button>

          <div id="comparison-section">
            <div class="section-title">Price Comparison</div>
            <table class="comparison">
              <thead><tr><th>Store</th><th>Price</th><th>Original Price</th></tr></thead>
              <tbody>${storeRowsHtml(detail.prices)}</tbody>
            </table>
          </div>

          <div id="history-section">
            <div class="section-title">Price History (Last 30 Days)</div>
            <div class="chart-wrap">
              <canvas id="price-chart" height="110"></canvas>
              <div class="history-stats" id="history-stats"></div>
            </div>
          </div>

          <div class="alert-box" id="alert-section">
            <div class="section-title" style="margin-top:0;">Price Drop Alert</div>
            <p style="margin:0 0 12px; color:var(--text-muted); font-size:0.88rem;">
              Get notified (demo) when the price falls to or below your target.
            </p>
            <input type="number" id="target-price-input" placeholder="Target price (₹)"
                   value="${detail.target_price ?? ''}" />
            <button class="btn btn-primary" id="set-alert-btn">Set Alert</button>
            <div id="alert-message"></div>
          </div>
        </div>
      </div>
    `;

    if (window.location.hash) {
      const target = document.querySelector(window.location.hash);
      if (target) {
        setTimeout(() => {
          target.scrollIntoView({ behavior: "smooth", block: "start" });
          target.classList.add("highlight-flash");
          setTimeout(() => target.classList.remove("highlight-flash"), 1600);
        }, 150);
      }
    }

    document.getElementById("wishlist-btn").addEventListener("click", () => toggleWishlist(detail.on_wishlist));
    document.getElementById("set-alert-btn").addEventListener("click", setAlert);

    loadHistory();
  } catch (e) {
    root.innerHTML = `<div class="empty-state">Could not load product: ${e.message}</div>`;
  }
}

async function loadHistory() {
  try {
    const data = await apiGet(`price_history.php?id=${productId}`);
    const labels = data.history.map(h => h.date.slice(5)); // MM-DD
    const values = data.history.map(h => h.price);

    const ctx = document.getElementById("price-chart");
    if (chartInstance) chartInstance.destroy();
    chartInstance = new Chart(ctx, {
      type: "line",
      data: {
        labels,
        datasets: [{
          label: "Average price (₹)",
          data: values,
          borderColor: "#2563eb",
          backgroundColor: "rgba(37,99,235,0.1)",
          fill: true,
          tension: 0.3,
          pointRadius: 0,
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { ticks: { callback: v => "₹" + v }, grid: { color: "#f1f5f9" } },
          x: { grid: { display: false } }
        }
      }
    });

    document.getElementById("history-stats").innerHTML = `
      <span>High: <b>${formatINR(data.high)}</b></span>
      <span>Low: <b>${formatINR(data.low)}</b></span>
      <span>Average: <b>${formatINR(data.average)}</b></span>
    `;
  } catch (e) {
    document.getElementById("history-stats").textContent = "Could not load price history.";
  }
}

async function toggleWishlist(currentlyOn) {
  const user = getCurrentUser();
  if (!user) {
    window.location.href = "login.html";
    return;
  }
  try {
    if (currentlyOn) {
      await apiPost("wishlist.php", { product_id: Number(productId) }, "DELETE");
    } else {
      await apiPost("wishlist.php", { product_id: Number(productId) });
    }
    loadProduct();
    renderNavAuth();
  } catch (e) {
    alert("Could not update wishlist: " + e.message);
  }
}

async function setAlert() {
  const user = getCurrentUser();
  if (!user) {
    window.location.href = "login.html";
    return;
  }
  const input = document.getElementById("target-price-input");
  const target = Number(input.value);
  const msgBox = document.getElementById("alert-message");

  if (!target || target <= 0) {
    msgBox.className = "alert-message wait";
    msgBox.textContent = "Enter a valid target price.";
    return;
  }

  try {
    const res = await apiPost("alert.php", { product_id: Number(productId), target_price: target });
    msgBox.className = "alert-message " + (res.triggered ? "ok" : "wait");
    msgBox.textContent = res.notification;
    renderNavAuth();
  } catch (e) {
    msgBox.className = "alert-message wait";
    msgBox.textContent = "Could not set alert: " + e.message;
  }
}

loadProduct();
