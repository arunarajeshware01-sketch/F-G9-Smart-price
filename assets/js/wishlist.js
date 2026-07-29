// PriceSmart - wishlist page logic

const wishlistRoot = document.getElementById("wishlist-root");

async function loadWishlist() {
  const user = getCurrentUser();
  if (!user) {
    wishlistRoot.innerHTML = `
      <div class="empty-state">
        <div class="icon-circle">♡</div>
        Please <a href="login.html" style="color:var(--primary); font-weight:600;">login</a> to view your wishlist.
      </div>`;
    return;
  }

  try {
    const data = await apiGet("wishlist.php");
    if (data.items.length === 0) {
      wishlistRoot.innerHTML = `
        <div class="empty-state">
          <div class="icon-circle">♡</div>
          Your wishlist is empty. <a href="index.html" style="color:var(--primary); font-weight:600;">Browse products</a>
        </div>`;
      return;
    }

    wishlistRoot.innerHTML = data.items.map(item => `
      <div class="wishlist-item">
        <a class="wishlist-item-link" href="product.html?id=${item.product_id}">
          <img src="${item.image_url}" alt="${item.name}" />
          <div class="info">
            <div class="category-tag">${item.category}</div>
            <h3 style="margin:2px 0;">${item.name}</h3>
            <div>Current lowest: <b>${formatINR(item.current_lowest_price)}</b></div>
            ${item.target_price
              ? `<div>Target: ${formatINR(item.target_price)} ${item.alert_triggered
                  ? '<span class="badge-lowest">Price dropped!</span>' : ""}</div>`
              : `<div style="color:var(--muted); font-size:0.85rem;">No target price set</div>`}
          </div>
        </a>
        <button class="btn btn-danger" data-id="${item.product_id}">Remove</button>
      </div>
    `).join("");

    wishlistRoot.querySelectorAll("button[data-id]").forEach(btn => {
      btn.addEventListener("click", async () => {
        const itemName = btn.closest(".wishlist-item")?.querySelector("h3")?.textContent || "this item";
        if (!confirm(`Remove "${itemName}" from your wishlist?`)) return;
        try {
          await apiPost("wishlist.php", { product_id: Number(btn.dataset.id) }, "DELETE");
          loadWishlist();
          renderNavAuth();
        } catch (e) {
          alert("Could not remove: " + e.message);
        }
      });
    });
  } catch (e) {
    wishlistRoot.innerHTML = `<div class="empty-state">Could not load wishlist: ${e.message}</div>`;
  }
}

loadWishlist();
