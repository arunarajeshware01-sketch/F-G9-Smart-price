// PriceSmart - login & register form handling

const loginBtn = document.getElementById("login-btn");
const registerBtn = document.getElementById("register-btn");
const errorBox = document.getElementById("auth-error");

if (loginBtn) {
  loginBtn.addEventListener("click", async () => {
    errorBox.textContent = "";
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;

    try {
      const data = await apiPost("login.php", { email, password });
      setCurrentUser(data.user);
      window.location.href = "index.html";
    } catch (e) {
      errorBox.textContent = e.message;
    }
  });
}

if (registerBtn) {
  registerBtn.addEventListener("click", async () => {
    errorBox.textContent = "";
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;

    try {
      const data = await apiPost("register.php", { name, email, password });
      setCurrentUser(data.user);
      errorBox.className = "alert-message ok";
      errorBox.textContent = "Account created! Check your email for a verification link, then head to the homepage...";
      setTimeout(() => window.location.href = "index.html", 2200);
    } catch (e) {
      errorBox.className = "auth-error";
      errorBox.textContent = e.message;
    }
  });
}
