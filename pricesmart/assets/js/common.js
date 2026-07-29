// PriceSmart - shared helpers used on every page

const API_BASE = "api"; // relative path works as long as the site is served from XAMPP htdocs/pricesmart

async function apiGet(path) {
  const res = await fetch(`${API_BASE}/${path}`, { credentials: "include" });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "Request failed");
  return data;
}

async function apiPost(path, body, method = "POST") {
  const res = await fetch(`${API_BASE}/${path}`, {
    method,
    credentials: "include",
    headers: { "Content-Type": "application/json" },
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
        <span style="font-weight:600;">Hi, ${user.name.split(" ")[0]}</span>
        <button class="btn btn-outline" id="logout-btn">Logout</button>
      `;
      document.getElementById("logout-btn").addEventListener("click", async () => {
        try { await apiPost("logout.php", {}); } catch (e) {}
        clearCurrentUser();
        window.location.href = "index.html";
      });
    } else {
      authSlot.innerHTML = `<a href="login.html" class="btn btn-primary">Login</a>`;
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
            <li><a href="index.html">Deals</a></li>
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

document.addEventListener("DOMContentLoaded", () => {
  renderNavAuth();
  renderFooter();
  wireCrossPageSearch();
});
