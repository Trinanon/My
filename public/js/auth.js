const authContainer = document.querySelector(".auth-container");

if (authContainer) {
  const loginUrl = new URL(authContainer.dataset.loginUrl, window.location.href);
  const signupUrl = new URL(authContainer.dataset.signupUrl, window.location.href);

  function setSignupMode(isSignup, updateHistory = true) {
    authContainer.classList.toggle("active", isSignup);

    const url = isSignup ? signupUrl : loginUrl;
    if (updateHistory && window.location.pathname !== url.pathname) {
      window.history.pushState({}, "", url);
    }
  }

  authContainer.querySelector(".signup-toggle").addEventListener("click", (event) => {
    event.preventDefault();
    setSignupMode(true);
  });

  authContainer.querySelector(".login-toggle").addEventListener("click", (event) => {
    event.preventDefault();
    setSignupMode(false);
  });

  window.addEventListener("popstate", () => {
    setSignupMode(window.location.pathname === signupUrl.pathname, false);
  });
}
