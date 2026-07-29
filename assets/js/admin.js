// PriceSmart - Admin panel: add/edit/delete products (is_admin users only).
// Server-side enforcement lives in api/admin_products.php (require_admin()); this
// page also checks client-side just to show a clean "access denied" instead of a
// confusing blank page for non-admins.

const CATEGORIES = ["Mobiles", "Laptops", "Headphones", "Smartwatch", "Tablets", "Speakers"];
const adminRoot = document.getElementById("admin-root");
let editingProductId = null;

function accessDenied(message) {
  adminRoot.innerHTML = `
    <div class="empty-state">
      <div class="icon-circle">🔒</div>
      ${message}
    </div>`;
}

function productFormHtml(product) {
  const p = product || { name: "", category: CATEGORIES[0], image_url: "", rating: 4, specs: "", prices: {} };
  const amazon = p.prices?.Amazon?.price || "";
  const flipkart = p.prices?.Flipkart?.price || "";
  const croma = p.prices?.Croma?.price || "";
  const originalPrice = p.prices?.Amazon?.original_price || p.prices?.Flipkart?.original_price || "";

  return `
    <form id="admin-product-form" class="admin-form">
      <h3>${product ? `Edit: ${product.name}` : "Add New Product"}</h3>
      <div class="admin-form-grid">
        <div>
          <label>Product name</label>
          <input type="text" id="af-name" value="${p.name}" required />
        </div>
        <div>
          <label>Category</label>
          <select id="af-category">
            ${CATEGORIES.map(c => `<option value="${c}" ${c === p.category ? "selected" : ""}>${c}</option>`).join("")}
          </select>
        </div>
        <div>
          <label>Rating (0-5)</label>
          <input type="number" id="af-rating" value="${p.rating}" min="0" max="5" step="0.1" />
        </div>
        <div>
          <label>Image URL (optional — leave blank for a default icon)</label>
          <input type="text" id="af-image" value="${p.image_url || ""}" placeholder="assets/images/... or https://..." />
        </div>
        <div class="admin-form-full">
          <label>Specs</label>
          <input type="text" id="af-specs" value="${p.specs || ""}" placeholder="e.g. 6.1-inch display, 128GB, 48MP camera" />
        </div>
        <div>
          <label>Amazon price (₹)</label>
          <input type="number" id="af-amazon" value="${amazon}" min="1" required />
        </div>
        <div>
          <label>Flipkart price (₹)</label>
          <input type="number" id="af-flipkart" value="${flipkart}" min="1" required />
        </div>
        <div>
          <label>Croma price (₹)</label>
          <input type="number" id="af-croma" value="${croma}" min="1" required />
        </div>
        <div>
          <label>Original price (₹, for discount %)</label>
          <input type="number" id="af-original" value="${originalPrice}" min="1" placeholder="Optional — defaults to highest store price" />
        </div>
      </div>
      <div class="admin-form-actions">
        <button type="submit" class="btn btn-primary">${product ? "Save Changes" : "Add Product"}</button>
        ${product ? `<button type="button" class="btn btn-outline" id="af-cancel">Cancel</button>` : ""}
      </div>
      <div id="admin-form-message"></div>
    </form>
  `;
}

function productRowHtml(p) {
  const amazon = p.prices?.Amazon?.price ?? "-";
  const flipkart = p.prices?.Flipkart?.price ?? "-";
  const croma = p.prices?.Croma?.price ?? "-";
  return `
    <tr>
      <td><img src="${p.image_url}" alt="${p.name}" class="admin-thumb" /></td>
      <td>${p.name}</td>
      <td>${p.category}</td>
      <td>₹${amazon} / ₹${flipkart} / ₹${croma}</td>
      <td>★ ${Number(p.rating).toFixed(1)}</td>
      <td class="admin-row-actions">
        <button type="button" class="btn btn-outline admin-edit-btn" data-id="${p.id}">Edit</button>
        <button type="button" class="btn btn-danger admin-delete-btn" data-id="${p.id}">Delete</button>
      </td>
    </tr>
  `;
}

async function loadAdminProducts() {
  try {
    const data = await apiPost("admin_products.php", { action: "list" });
    window.__adminProducts = data.products;

    adminRoot.innerHTML = `
      <div id="admin-form-slot">${productFormHtml(null)}</div>
      <div class="section-title">All Products (${data.products.length})</div>
      <div class="admin-table-wrap">
        <table class="comparison admin-table">
          <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Prices (A/F/C)</th><th>Rating</th><th>Actions</th></tr></thead>
          <tbody>${data.products.map(productRowHtml).join("")}</tbody>
        </table>
      </div>
    `;

    wireAdminForm(null);

    adminRoot.querySelectorAll(".admin-edit-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        const product = window.__adminProducts.find(p => p.id === Number(btn.dataset.id));
        document.getElementById("admin-form-slot").innerHTML = productFormHtml(product);
        wireAdminForm(product);
        document.getElementById("admin-form-slot").scrollIntoView({ behavior: "smooth" });
      });
    });

    adminRoot.querySelectorAll(".admin-delete-btn").forEach(btn => {
      btn.addEventListener("click", async () => {
        const product = window.__adminProducts.find(p => p.id === Number(btn.dataset.id));
        if (!confirm(`Delete "${product.name}"? This cannot be undone.`)) return;
        try {
          await apiPost("admin_products.php", { action: "delete", product_id: product.id });
          loadAdminProducts();
        } catch (e) {
          alert("Could not delete: " + e.message);
        }
      });
    });
  } catch (e) {
    adminRoot.innerHTML = `<div class="empty-state">Could not load products: ${e.message}</div>`;
  }
}

function wireAdminForm(product) {
  const form = document.getElementById("admin-product-form");
  const cancelBtn = document.getElementById("af-cancel");

  if (cancelBtn) {
    cancelBtn.addEventListener("click", () => {
      document.getElementById("admin-form-slot").innerHTML = productFormHtml(null);
      wireAdminForm(null);
    });
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const msgBox = document.getElementById("admin-form-message");
    const payload = {
      name: document.getElementById("af-name").value.trim(),
      category: document.getElementById("af-category").value,
      rating: Number(document.getElementById("af-rating").value),
      image_url: document.getElementById("af-image").value.trim(),
      specs: document.getElementById("af-specs").value.trim(),
      amazon: Number(document.getElementById("af-amazon").value),
      flipkart: Number(document.getElementById("af-flipkart").value),
      croma: Number(document.getElementById("af-croma").value),
      original_price: Number(document.getElementById("af-original").value) || 0
    };

    try {
      if (product) {
        payload.action = "update";
        payload.product_id = product.id;
      } else {
        payload.action = "create";
      }
      await apiPost("admin_products.php", payload);
      loadAdminProducts();
    } catch (err) {
      msgBox.className = "alert-message wait";
      msgBox.textContent = "Could not save: " + err.message;
    }
  });
}

(async function initAdmin() {
  const user = getCurrentUser();
  if (!user) {
    accessDenied(`Please <a href="login.html">login</a> with an admin account to access this page.`);
    return;
  }
  if (!user.is_admin) {
    accessDenied(`Your account doesn't have admin access.`);
    return;
  }
  loadAdminProducts();
})();
