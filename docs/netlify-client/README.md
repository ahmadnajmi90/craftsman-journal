<a id="a-static-frontend-for-the-laravel-api-deployment-lab"></a>

# A static frontend for the Laravel API deployment activity

Publish **only this directory** to Netlify. It contains plain HTML, JavaScript, and CSS, with no frontend build or package installation. Laravel/PHP remains at the backend host. The client demonstrates sign-in, the first page of posts, refresh, and token revocation at logout. It does not implement registration or CRUD forms; use the Laravel Blade interface for those.

## Prepare the Laravel backend

Follow the [student hosting guide](../student-hosting.md#optional-netlify-frontend-and-laravel-api-exercise). Register your own account through the backend's `/register` page. Publish/configure Laravel CORS with the exact frontend origin, API paths, permitted methods, `Authorization`, `Accept`, and `Content-Type`, and `supports_credentials=false` for this Bearer activity. Rebuild the backend's configuration cache.

## Try it locally

From this folder, run a temporary development server:

```sh
php -S localhost:5173 -t .
```

Open `http://localhost:5173`. Add that exact origin to Laravel's CORS configuration. Enter your local backend origin (for example `http://127.0.0.1:8000`) and an account you created there. HTTP is permitted only for loopback development; a hosted backend must use HTTPS. This frontend server is for local practice, not production PHP hosting.

## Publish for free on Netlify

Choose one method:

- **Manual deploy:** copy `index.html`, `app.js`, and `style.css` into a standalone folder and use Netlify's manual folder deployment. Do not upload the Laravel application or its environment/database files.
- **Git deployment:** use a repository containing this folder's files, leave the build command empty, and publish `.`. With the course monorepo, use `examples/craftsman-journal/docs/netlify-client` as the base directory, an empty build command, and `.` as the publish directory. This directory has no Composer/npm manifest and needs no build.

Netlify supplies the frontend URL and HTTPS. On the current credit-based plans, new projects can start private: publish the project and verify its URL in a signed-out/private browser window. Add its exact origin to Laravel CORS and rebuild the backend configuration cache. Enter the HTTPS **Laravel** origin on the page, not the Netlify origin. No SPA rewrite is needed because the client has one page and no client-side routing. Check [Netlify manual deploys](https://docs.netlify.com/deploy/create-deploys/#deploy-with-drag-and-drop), [build configuration](https://docs.netlify.com/build/configure-builds/overview/), and [Free plan limits](https://www.netlify.com/pricing/) before publishing.

## Verify the result

1. Incorrect credentials produce a controlled error; the password field is cleared after the attempt.
2. Correct credentials receive a token from `POST /api/tokens` and render `GET /api/posts`'s `data` array. An empty account shows a helpful empty state.
3. Create/edit a post using the Laravel interface, then refresh the client list. Only the first paginated API page is shown.
4. Logout sends `DELETE /api/tokens/current`. Its 204 response is not parsed as JSON. The token is revoked and the client list is cleared.
5. Refreshing the page requires sign-in again. The client stores no token in localStorage, cookies, a URL, or frontend source. Closing/refreshing does not revoke an issued token; sign out first. Backend tokens also have their configured expiry.
6. Check browser preflight/API requests and a separate normal account's denied private-resource access. CORS is not authorization.

Use only your own trusted backend and non-sensitive activity data. Database credentials stay on the PHP server. This minimal memory-only client is a coursework demonstration; it is not a complete production SPA authentication design. Remote Netlify deployment has not been executed by the course update. Local integration verification is recorded in the course repository's README.
