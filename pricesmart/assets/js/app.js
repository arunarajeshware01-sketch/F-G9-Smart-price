// PriceSmart - home page logic
// Home shows ONLY category tiles by default. Products are fetched and shown
// only after the user searches or taps a category — never on page load.

let currentCategory = "All";
let currentQuery = "";

const resultsSection = document.getElementById("results-section");
const searchPrompt = document.getElementById("search-prompt");
const resultsTitle = document.getElementById("results-title");

function skeletonGrid(count = 8) {
  return Array.from({ length: count }).map(() => `
    <div class="skeleton-card">
      <div class="skeleton-block thumb-sk"></div>
      <div class="skeleton-block line-sk"></div>
      <div class="skeleton-block line-sk short"></div>
    </div>
  `).join("");
}

// ---------- Category tiles ----------
async function loadCategories() {
  const grid = document.getElementById("category-grid");
  try {
    const data = await apiGet("categories.php");
    grid.innerHTML = data.categories.map(c => `
      <div class="category-tile" data-category="${c.name}">
        <div class="tile-icon"><img src="${c.image_url}" alt="${c.name}" /></div>
        <div class="tile-name">${c.name}</div>
        <div class="tile-count">${c.count} product${c.count === 1 ? "" : "s"}</div>
      </div>
    `).join("");

    grid.querySelectorAll(".category-tile").forEach(tile => {
      tile.addEventListener("click", () => {
        document.getElementById("search-input").value = "";
        currentQuery = "";
        currentCategory = tile.dataset.category;
        syncChipsToCategory(currentCategory);
        runSearch();
      });
    });
  } catch (e) {
    grid.innerHTML = `<div class="empty-state">Could not load categories: ${e.message}</div>`;
  }
}

function syncChipsToCategory(category) {
  document.querySelectorAll(".chip").forEach(c => {
    c.classList.toggle("active", c.dataset.category === category);
  });
}

// ---------- Results rendering ----------
function renderProducts(products) {
  const grid = document.getElementById("product-grid");

  if (products.length === 0) {
    grid.innerHTML = `
      <div class="empty-state" style="grid-column: 1 / -1;">
        <div class="icon-circle">🔍</div>
        No products found. Try a different search or category.
      </div>`;
    return;
  }

  grid.innerHTML = products.map(p => `
    <a class="product-card" href="product.html?id=${p.id}">
      <div class="thumb">
        ${p.discount_percent > 0 ? `<span class="discount-flag">${p.discount_percent}% OFF</span>` : ""}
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
      </div>
    </a>
  `).join("");
}

function showResults() {
  searchPrompt.style.display = "none";
  resultsSection.style.display = "block";
}

function hideResults() {
  resultsSection.style.display = "none";
  searchPrompt.style.display = "block";
}

async function runSearch() {
  showResults();
  resultsTitle.textContent = currentQuery
    ? `Results for "${currentQuery}"`
    : (currentCategory !== "All" ? currentCategory : "All Products");

  const grid = document.getElementById("product-grid");
  grid.innerHTML = skeletonGrid();

  try {
    const params = new URLSearchParams();
    if (currentQuery) params.set("q", currentQuery);
    if (currentCategory && currentCategory !== "All") params.set("category", currentCategory);
    const data = await apiGet(`products.php?${params.toString()}`);
    renderProducts(data.products);
    resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
  } catch (e) {
    grid.innerHTML = `<div class="empty-state">Could not load products: ${e.message}</div>`;
  }
}

document.getElementById("search-btn").addEventListener("click", () => {
  const val = document.getElementById("search-input").value.trim();
  if (!val) return;
  currentQuery = val;
  currentCategory = "All";
  syncChipsToCategory("All");
  runSearch();
});

document.getElementById("search-input").addEventListener("keydown", (e) => {
  if (e.key === "Enter") {
    const val = e.target.value.trim();
    if (!val) return;
    currentQuery = val;
    currentCategory = "All";
    syncChipsToCategory("All");
    runSearch();
  }
});

document.getElementById("category-chips").addEventListener("click", (e) => {
  if (!e.target.classList.contains("chip")) return;
  syncChipsToCategory(e.target.dataset.category);
  currentCategory = e.target.dataset.category;
  runSearch();
});

document.getElementById("clear-search").addEventListener("click", () => {
  document.getElementById("search-input").value = "";
  currentQuery = "";
  currentCategory = "All";
  hideResults();
});

// ---------- Recently viewed (a small feature that's actually unique to this build) ----------
function renderRecentlyViewed() {
  const strip = document.getElementById("recent-strip");
  const scroll = document.getElementById("recent-scroll");
  let recent = [];
  try {
    recent = JSON.parse(localStorage.getItem("pricesmart_recent") || "[]");
  } catch {
    recent = [];
  }

  if (recent.length === 0) {
    strip.classList.remove("visible");
    return;
  }

  strip.classList.add("visible");
  scroll.innerHTML = recent.map(item => `
    <a class="recent-item" href="product.html?id=${item.id}">
      <img src="${item.image_url}" alt="${item.name}" />
      <div class="name">${item.name}</div>
    </a>
  `).join("");
}

// ---------- Trust-bar feature buttons ----------
// Behavior depends on who's asking:
//  - "Personal wishlist"  -> always goes to the real wishlist page.
//  - "Price-drop alerts"  -> not logged in: send to login. Logged in: their wishlist page,
//                            which already shows each item's target price + drop status.
//  - "Comparison"/"History" -> not logged in, or logged in with an empty wishlist: show all
//                            products to browse/compare. Logged in with wishlist items: jump
//                            straight into their most recently tracked product's comparison
//                            table or price-history chart.
async function handleTrustBarClick(feature) {
  const user = getCurrentUser();

  if (feature === "wishlist") {
    window.location.href = "wishlist.html";
    return;
  }

  if (feature === "alerts") {
    window.location.href = user ? "wishlist.html" : "login.html";
    return;
  }

  if (user) {
    try {
      const data = await apiGet("wishlist.php");
      if (data.items && data.items.length > 0) {
        const targetId = data.items[0].product_id;
        const anchor = feature === "comparison" ? "comparison-section" : "history-section";
        window.location.href = `product.html?id=${targetId}#${anchor}`;
        return;
      }
    } catch (e) {
      // fall through to "browse all" below
    }
  }

  currentQuery = "";
  document.getElementById("search-input").value = "";
  currentCategory = "All";
  syncChipsToCategory("All");
  runSearch();
}

document.querySelectorAll(".trust-item").forEach(btn => {
  btn.addEventListener("click", () => handleTrustBarClick(btn.dataset.feature));
});

loadCategories();
renderRecentlyViewed();

// If we arrived here via the search bar on another page (product/wishlist), the query
// is passed as ?q=... — run that search immediately instead of showing an empty homepage.
(function runSearchFromUrlIfPresent() {
  const urlParams = new URLSearchParams(window.location.search);
  const qParam = urlParams.get("q");
  const categoryParam = urlParams.get("category");

  if (qParam) {
    document.getElementById("search-input").value = qParam;
    currentQuery = qParam;
    currentCategory = "All";
    syncChipsToCategory("All");
    runSearch();
  } else if (categoryParam) {
    currentCategory = categoryParam;
    syncChipsToCategory(categoryParam);
    runSearch();
  }
})();
