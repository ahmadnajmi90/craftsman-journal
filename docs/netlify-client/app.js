const loginForm = document.querySelector("#login-form");
const apiInput = document.querySelector("#api-url");
const emailInput = document.querySelector("#email");
const passwordInput = document.querySelector("#password");
const signInButton = document.querySelector("#sign-in");
const refreshButton = document.querySelector("#refresh");
const signOutButton = document.querySelector("#sign-out");
const status = document.querySelector("#status");
const postsList = document.querySelector("#posts");
const empty = document.querySelector("#empty");
let token = null;
let apiOrigin = null;
let busy = false;

function controls() {
  signInButton.disabled = busy || Boolean(token);
  refreshButton.disabled = busy || !token;
  signOutButton.disabled = busy || !token;
  apiInput.disabled = busy || Boolean(token);
  emailInput.disabled = busy || Boolean(token);
  passwordInput.disabled = busy || Boolean(token);
}

function backendOrigin(value) {
  const url = new URL(value);
  const local = ["localhost", "127.0.0.1", "[::1]"].includes(url.hostname);
  if (url.protocol !== "https:" && !(local && url.protocol === "http:")) {
    throw new Error(
      "Use HTTPS for your hosted Laravel backend. HTTP is allowed only for local practice.",
    );
  }
  if (url.username || url.password || url.pathname !== "/" || url.search || url.hash) {
    throw new Error("Enter only the backend origin, such as https://your-account.alwaysdata.net.");
  }
  return url.origin;
}

async function request(path, options = {}) {
  const headers = { Accept: "application/json", ...options.headers };
  if (token) headers.Authorization = "Bearer " + token;
  let response;
  try {
    response = await fetch(new URL(path, apiOrigin), { ...options, headers });
  } catch {
    throw new Error(
      "Cannot reach the API. Check its URL, HTTPS certificate, and Laravel CORS configuration.",
    );
  }
  if (!response.ok) {
    if (response.status === 401 && token) {
      token = null;
      postsList.replaceChildren();
      empty.textContent = "Your session expired. Sign in again.";
    }
    throw new Error(
      "API request failed (" +
        response.status +
        "). Check credentials, validation, token access, or rate limits.",
    );
  }
  if (response.status === 204) return null;
  try {
    return await response.json();
  } catch {
    throw new Error("Expected JSON from the API. Confirm the backend URL and API routes.");
  }
}

async function loadPosts() {
  const page = await request("/api/posts");
  if (!Array.isArray(page.data))
    throw new Error("The post response must contain a paginated data array.");
  postsList.replaceChildren();
  for (const post of page.data) {
    const item = document.createElement("li");
    const title = document.createElement("strong");
    title.textContent = post.title;
    const visibility = document.createElement("span");
    visibility.textContent = post.status === "published" ? "Published" : "Draft";
    item.append(title, visibility);
    postsList.append(item);
  }
  empty.textContent = page.data.length
    ? "Showing the first page of posts. Use the Laravel app to create and edit entries."
    : "No posts yet. Create an entry in your Laravel app, then refresh here.";
  status.textContent = "Connected. Loaded " + page.data.length + " posts.";
}

async function perform(action) {
  if (busy) return;
  busy = true;
  controls();
  try {
    await action();
  } catch (error) {
    status.textContent = error.message;
  } finally {
    busy = false;
    controls();
  }
}

loginForm.addEventListener("submit", (event) => {
  event.preventDefault();
  perform(async () => {
    apiOrigin = backendOrigin(apiInput.value.trim());
    status.textContent = "Signing in to your Laravel backend…";
    let login;
    try {
      login = await request("/api/tokens", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          email: emailInput.value.trim(),
          password: passwordInput.value,
          device_name: "netlify-coursework-lab",
        }),
      });
    } finally {
      passwordInput.value = "";
    }
    if (typeof login.token !== "string" || !login.token)
      throw new Error("The sign-in response did not contain a token.");
    token = login.token;
    await loadPosts();
  });
});

refreshButton.addEventListener("click", () => perform(loadPosts));
signOutButton.addEventListener("click", () =>
  perform(async () => {
    status.textContent = "Revoking the API token…";
    await request("/api/tokens/current", { method: "DELETE" });
    token = null;
    postsList.replaceChildren();
    empty.textContent = "Signed out. Your API token was revoked.";
    status.textContent = "Signed out successfully.";
  }),
);

controls();
