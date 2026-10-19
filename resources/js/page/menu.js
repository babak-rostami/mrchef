document.addEventListener("DOMContentLoaded", () => {
    const loginBtn = document.getElementById("login-btn");


    // Login modal
    if (loginBtn) {
        loginBtn.addEventListener("click", () => {
            openModal("user-login");
        });
    }
});
