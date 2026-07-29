// PriceSmart - shared helpers used on every page

const API_BASE = "api"; // relative path works as long as the site is served from XAMPP htdocs/pricesmart

let cachedCsrfToken = null;

async function ensureCsrfToken() {
  if (cachedCsrfToken) return cachedCsrfToken;
  try {
    const res = await fetch(`${API_BASE}/csrf_token.php`, { credentials: "include" });
    const data = await res.json();
    cachedCsrfToken = data.csrf_token;
  } catch {
    cachedCsrfToken = "";
  }
  return cachedCsrfToken;
}

async function apiGet(path) {
  const res = await fetch(`${API_BASE}/${path}`, { credentials: "include" });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "Request failed");
  return data;
}

async function apiPost(path, body, method = "POST") {
  const token = await ensureCsrfToken();
  const res = await fetch(`${API_BASE}/${path}`, {
    method,
    credentials: "include",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
    body: JSON.stringify(body || {})
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "Request failed");
  return data;
}

function getCurrentUser() {
  try {
    return JSON.parse(localStorage.getItem("pricesmart_user") || "null");
  } catch {
    return null;
  }
}

function setCurrentUser(user) {
  localStorage.setItem("pricesmart_user", JSON.stringify(user));
}

function clearCurrentUser() {
  localStorage.removeItem("pricesmart_user");
}

function formatINR(amount) {
  if (amount === null || amount === undefined) return "-";
  return "₹" + Number(amount).toLocaleString("en-IN");
}

// Renders the navbar login/logout control + wishlist count on every page.
async function renderNavAuth() {
  const authSlot = document.getElementById("nav-auth-slot");
  const wishlistCount = document.getElementById("wishlist-count");
  const user = getCurrentUser();

  if (authSlot) {
    if (user) {
      authSlot.innerHTML = `
        ${user.is_admin ? `<a href="admin.html" class="btn btn-outline" style="margin-right:8px;">Admin</a>` : ""}
        <span style="font-weight:600;">Hi, ${user.name.split(" ")[0]}</span>
        <button class="btn btn-outline" id="logout-btn">Logout</button>
      `;
      document.getElementById("logout-btn").addEventListener("click", async () => {
        try { await apiPost("logout.php", {}); } catch (e) {}
        clearCurrentUser();
        window.location.href = "index.html";
      });
    } else {
      authSlot.innerHTML = `
        <a href="admin-login.html" class="btn btn-outline" style="margin-right:8px;">Admin Login</a>
        <a href="login.html" class="btn btn-primary">Login</a>
      `;
    }
  }

  if (wishlistCount) {
    if (user) {
      try {
        const data = await apiGet("wishlist.php");
        wishlistCount.textContent = data.count;
      } catch {
        wishlistCount.textContent = "0";
      }
    } else {
      wishlistCount.textContent = "0";
    }
  }
}

// Renders the shared footer into any page with <div id="site-footer"></div>
function renderFooter() {
  const slot = document.getElementById("site-footer");
  if (!slot) return;
  slot.innerHTML = `
    <footer class="site-footer">
      <div class="footer-grid">
        <div class="footer-brand">
          <div class="logo"><span class="mark">P</span>Price<span>Smart</span></div>
          <p>A mini-project built to demonstrate price comparison, history tracking and wishlist
             alerts across Amazon, Flipkart and Croma — B.Tech Computer Engineering, ZCOER.</p>
        </div>
        <div>
          <h4>Explore</h4>
          <ul>
            <li><a href="index.html">Home</a></li>
            <li><a href="wishlist.html">Wishlist</a></li>
            <li><a href="deals.html">Deals</a></li>
          </ul>
        </div>
        <div>
          <h4>Categories</h4>
          <ul>
            <li><a href="index.html">Mobiles</a></li>
            <li><a href="index.html">Laptops</a></li>
            <li><a href="index.html">Headphones</a></li>
            <li><a href="index.html">Smartwatch</a></li>
          </ul>
        </div>
        <div class="footer-newsletter">
          <h4>Stay in the loop</h4>
          <input type="email" placeholder="you@email.com" />
          <button class="btn btn-primary btn-block" type="button" onclick="alert('This is a demo mini-project — newsletter signup is not wired to a real service.')">Notify me of price drops</button>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; ${new Date().getFullYear()} PriceSmart — Group 9, ZCOER</span>
        <span>Prices shown are sample data for demonstration purposes.</span>
      </div>
    </footer>
  `;
}

// Makes the navbar search bar work on every page EXCEPT index.html — index.html has its
// own in-page search logic (assets/js/app.js). On any other page, searching just takes
// you to the home page's results with that query pre-filled and already run.
function wireCrossPageSearch() {
  const input = document.getElementById("search-input");
  const btn = document.getElementById("search-btn");
  if (!input || !btn) return;

  // index.html has #category-grid; if it's present, app.js already owns this search bar.
  if (document.getElementById("category-grid")) return;

  input.disabled = false;

  const goSearch = () => {
    const value = input.value.trim();
    if (!value) return;
    window.location.href = "index.html?q=" + encodeURIComponent(value);
  };

  btn.addEventListener("click", goSearch);
  input.addEventListener("keydown", (e) => {
    if (e.key === "Enter") goSearch();
  });
}

// ---------- Price-drop alert bell + popup toast ----------
// Shown on every page (via nav-actions) for logged-in users. Counts how many wishlist
// items currently have alert_triggered = true (from wishlist.php), same data source as
// the email alerts, so the in-app badge and the emails always agree with each other.
// A popup toast fires only for NEWLY-triggered drops (tracked in localStorage) so it
// doesn't nag on every page load — the bell badge count itself is always live though.

function ensureAlertBell() {
  const navActions = document.querySelector(".nav-actions");
  if (!navActions) return null;

  let bell = document.getElementById("alert-bell");
  if (bell) return bell;

  bell = document.createElement("div");
  bell.id = "alert-bell";
  bell.className = "alert-bell";
  bell.innerHTML = `
    <button type="button" class="alert-bell-btn" id="alert-bell-btn" aria-label="Price drop alerts">
      <span aria-hidden="true">🔔</span>
      <span class="alert-bell-badge" id="alert-bell-badge" style="display:none;">0</span>
    </button>
    <div class="alert-bell-dropdown" id="alert-bell-dropdown" style="display:none;"></div>
  `;

  const wishlistLink = navActions.querySelector(".wishlist-link");
  if (wishlistLink) {
    navActions.insertBefore(bell, wishlistLink);
  } else {
    navActions.insertBefore(bell, navActions.firstChild);
  }

  document.getElementById("alert-bell-btn").addEventListener("click", (e) => {
    e.stopPropagation();
    const dropdown = document.getElementById("alert-bell-dropdown");
    dropdown.style.display = dropdown.style.display === "none" ? "block" : "none";
  });

  document.addEventListener("click", (e) => {
    if (!bell.contains(e.target)) {
      const dropdown = document.getElementById("alert-bell-dropdown");
      if (dropdown) dropdown.style.display = "none";
    }
  });

  return bell;
}

function removeAlertBell() {
  document.getElementById("alert-bell")?.remove();
}

function renderAlertBell(triggered) {
  const bell = ensureAlertBell();
  if (!bell) return;

  const badge = document.getElementById("alert-bell-badge");
  const dropdown = document.getElementById("alert-bell-dropdown");

  if (triggered.length > 0) {
    badge.style.display = "flex";
    badge.textContent = triggered.length;
  } else {
    badge.style.display = "none";
  }

  dropdown.innerHTML = triggered.length === 0
    ? `<div class="alert-bell-empty">No price drops yet. You'll see it here (and get an email) the moment a target price is hit.</div>`
    : triggered.map(item => `
        <a class="alert-bell-item" href="product.html?id=${item.product_id}">
          <img src="${item.image_url}" alt="${item.name}" />
          <div>
            <div class="alert-bell-item-name">${item.name}</div>
            <div class="alert-bell-item-price">Now ${formatINR(item.current_lowest_price)}
              <span class="alert-bell-item-target">(target ${formatINR(item.target_price)})</span></div>
          </div>
        </a>
      `).join("");
}

function showPriceDropToast(totalCount, newItems) {
  const toast = document.createElement("div");
  toast.className = "price-drop-toast";
  const names = newItems.map(i => i.name).slice(0, 3).join(", ");
  const extra = newItems.length > 3 ? " and more" : "";
  toast.innerHTML = `
    <div class="toast-icon">🔔</div>
    <div class="toast-body">
      <div class="toast-title">Price drop${totalCount > 1 ? "s" : ""}! (${totalCount} item${totalCount > 1 ? "s" : ""} total)</div>
      <div class="toast-msg">${names}${extra} just hit your target price.</div>
      <a href="wishlist.html" class="toast-link">View wishlist &rarr;</a>
    </div>
    <button type="button" class="toast-close" aria-label="Dismiss">&times;</button>
  `;
  document.body.appendChild(toast);
  toast.querySelector(".toast-close").addEventListener("click", () => toast.remove());
  requestAnimationFrame(() => toast.classList.add("visible"));
  setTimeout(() => {
    toast.classList.remove("visible");
    setTimeout(() => toast.remove(), 400);
  }, 8000);
}

async function checkPriceAlerts() {
  const user = getCurrentUser();
  if (!user) {
    removeAlertBell();
    return;
  }

  try {
    const data = await apiGet("wishlist.php");
    const triggered = (data.items || []).filter(item => item.alert_triggered);
    renderAlertBell(triggered);

    let seenIds = [];
    try {
      seenIds = JSON.parse(localStorage.getItem("pricesmart_seen_alerts") || "[]");
    } catch {
      seenIds = [];
    }

    const newDrops = triggered.filter(item => !seenIds.includes(item.product_id));
    if (newDrops.length > 0) {
      showPriceDropToast(triggered.length, newDrops);
      localStorage.setItem("pricesmart_seen_alerts", JSON.stringify(triggered.map(i => i.product_id)));
    }
  } catch (e) {
    // Not logged in / API error — just skip silently, no bell.
  }
}

document.addEventListener("DOMContentLoaded", () => {
  renderNavAuth();
  renderFooter();
  wireCrossPageSearch();
  checkPriceAlerts();
});
