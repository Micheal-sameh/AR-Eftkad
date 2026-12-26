package com.eftkad.app;

import static com.eftkad.app.WebScripts.CHECK_AUTH_JS;
import static com.eftkad.app.WebScripts.CLEAR_AUTH_JS;
import static com.eftkad.app.WebScripts.LOAD_IN_FRAME_JS;
import static com.eftkad.app.WebScripts.SERVER_ERROR_PAGE_JS;

import android.Manifest;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.webkit.JavascriptInterface;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebView;
import android.widget.Toast;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import android.content.Intent;

import org.json.JSONObject;

import java.net.HttpURLConnection;
import java.net.URL;
import java.util.concurrent.atomic.AtomicBoolean;

import com.capacitorjs.plugins.splashscreen.SplashScreenPlugin;
import com.getcapacitor.BridgeActivity;
import com.getcapacitor.BridgeWebViewClient;
import com.getcapacitor.JSObject;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginHandle;

public class MainActivity extends BridgeActivity {

    private static final String BASE_HOST = "eftkad.avarewase.com";
    static final String BASE_URL = "https://" + BASE_HOST;
    private static final String VISITS_URL = BASE_URL + "/visits";
    private static final String LOGIN_URL = BASE_URL + "/login";
    private static final String ABOUT_URL = BASE_URL + "/about/info?app=1";
    private static final String OFFLINE_URL = "file:///android_asset/public/offline.html";
    // Same page, in "server problem" mode: says the service is unavailable and retries by itself.
    private static final String SERVER_ERROR_URL = OFFLINE_URL + "#server";
    // One background availability check at a time (the retry button and the 5 s auto-retry share it).
    private final AtomicBoolean retrying = new AtomicBoolean(false);
    private static final long SPLASH_TIMEOUT_MS = 10000;
    private static final long RELOCK_AFTER_MS = 60000;

    private final Handler handler = new Handler(Looper.getMainLooper());
    private final Runnable splashTimeout = () -> hideSplash(getBridge().getWebView());
    private final AppUpdater updater = new AppUpdater(this);
    private final BiometricLock lock = new BiometricLock(this, handler, this::signOut, () -> AboutDialog.show(this, ABOUT_URL));
    private boolean splashHidden = false;
    private String target = null; // "visits" or "login", set once the auth check has run
    private long stoppedAt = 0;
    // A shared visit link (https://eftkad.avarewase.com/visits/<id>) the app was opened with; shown once
    // the user is signed in and unlocked, instead of the visits list.
    private String pendingLink = null;

    @Override
    public void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        pendingLink = visitLink(getIntent());

        // Hold the splash while the app decides where to go: /visits when the stored
        // token is valid (after biometric unlock), /login otherwise. The splash is
        // hidden only once that page has loaded.
        getBridge().setWebViewClient(new BridgeWebViewClient(getBridge()) {
            // The About Church page shows the church's website in a frame. Capacitor sends every
            // link to another site out to the system browser, even one tapped inside that frame.
            // For the church's own site instead:
            //  - a link that navigates the frame itself stays in the frame;
            //  - a link that opens a new window or replaces the page (target=_blank/_top, window.open)
            //    is loaded into the frame, while the About Church page is showing.
            // Links to other sites (which the CSP and most sites won't allow in a frame anyway),
            // other schemes (tel:, mailto:, whatsapp:...) and other pages keep Capacitor's handling.
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri url = request.getUrl();
                if (isFramedSite(url)) {
                    if (!request.isForMainFrame()) return false;
                    if (onFramedPage(view)) {
                        view.evaluateJavascript(LOAD_IN_FRAME_JS.replace("__URL__", JSONObject.quote(url.toString())), null);
                        return true;
                    }
                }
                return super.shouldOverrideUrlLoading(view, request);
            }

            // The site answered with a server error (e.g. Cloudflare's 502 while the app container
            // restarts): show our own retrying page instead of leaving the user on a dead error page.
            @Override
            public void onReceivedHttpError(WebView view, WebResourceRequest request, WebResourceResponse errorResponse) {
                super.onReceivedHttpError(view, request, errorResponse);
                if (request.isForMainFrame() && errorResponse.getStatusCode() >= 500) {
                    view.loadUrl(SERVER_ERROR_URL);
                }
            }

            // Page could not be loaded at all (connection refused/reset, TLS or DNS failure).
            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                super.onReceivedError(view, request, error);
                if (request.isForMainFrame() && !String.valueOf(request.getUrl()).startsWith("file:")) {
                    view.loadUrl(isOnline() ? SERVER_ERROR_URL : OFFLINE_URL);
                }
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                super.onPageFinished(view, url);
                if (url == null) return;
                if (!url.startsWith("file:")) {
                    // The site's service worker answers navigations, and the web view does not report
                    // HTTP errors for those (onReceivedHttpError never fires), so look at the page that
                    // actually loaded: a Cloudflare / nginx 5xx page gets replaced by our retrying page.
                    view.evaluateJavascript(SERVER_ERROR_PAGE_JS, result -> {
                        if ("true".equals(result)) view.loadUrl(SERVER_ERROR_URL);
                    });
                }
                if (url.startsWith("file:")) {
                    lock.remove();
                    hideSplash(view);
                    return;
                }
                // First visits page after a fresh sign-in: ask for location (not while the biometric lock is up)
                String loadedPath = Uri.parse(url).getPath();
                if (loadedPath != null && loadedPath.startsWith("/visits") && !lock.isPrompting() && !lock.isShowing()) {
                    handler.postDelayed(MainActivity.this::askForLocationOnce, 1500);
                    handler.postDelayed(MainActivity.this::checkForUpdate, 5000);
                }
                if (lock.isShowing() && !lock.isPrompting() && !lock.hasPendingUnlock() && target != null && onTargetPage(view)) {
                    handler.postDelayed(lock::remove, 350);
                }
                if (splashHidden) return;
                if (target == null) {
                    view.evaluateJavascript(CHECK_AUTH_JS, null);
                    return;
                }
                if (!lock.isPrompting() && onTargetPage(view)) {
                    // let the page paint before revealing it
                    handler.postDelayed(() -> hideSplash(view), 350);
                }
            }
        });

        handler.postDelayed(splashTimeout, SPLASH_TIMEOUT_MS);
    }

    /** The visit URL carried by a VIEW intent, or null when it isn't one of our visit links. */
    private String visitLink(Intent intent) {
        Uri uri = intent == null ? null : intent.getData();
        if (uri == null || !"https".equals(uri.getScheme()) || !"eftkad.avarewase.com".equals(uri.getHost())) return null;
        String path = uri.getPath();
        return path != null && path.matches("/visits/\\d+") ? BASE_URL + path : null;
    }

    // Tapped a shared link while the app is already running.
    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        String link = visitLink(intent);
        if (link == null) return;
        pendingLink = link;
        // Already signed in and unlocked: go straight to it. Otherwise it opens after sign-in / unlock.
        if ("visits".equals(target) && !lock.isShowing() && !lock.hasPendingUnlock()) {
            pendingLink = null;
            getBridge().getWebView().loadUrl(link);
        }
    }

    private boolean onTargetPage(WebView view) {
        String path = Uri.parse(String.valueOf(view.getUrl())).getPath();
        return target != null && path != null && path.startsWith("/" + target);
    }

    /** Sites shown in the app's frames: the church website (same hosts as frame-src in the site's CSP). */
    private static boolean isFramedSite(Uri url) {
        String host = url.getHost();
        return "https".equals(url.getScheme()) && ("avarewase.org".equals(host) || "www.avarewase.org".equals(host));
    }

    /** One of the app's framed-site pages is showing (About Church, Your Service Helper). */
    private boolean onFramedPage(WebView view) {
        Uri current = Uri.parse(String.valueOf(view.getUrl()));
        String path = current.getPath();
        return BASE_HOST.equals(current.getHost()) && path != null
            && (path.startsWith("/about-church") || path.startsWith("/service-helper"));
    }

    private void hideSplash(WebView view) {
        if (splashHidden) return;
        splashHidden = true;
        handler.removeCallbacks(splashTimeout);
        // Hide it natively: the bundled offline / maintenance page (file://) has no Capacitor bridge, so a
        // JS SplashScreen.hide() there did nothing and the splash covered that page forever.
        PluginHandle splash = getBridge().getPlugin("SplashScreen");
        if (splash != null && splash.getInstance() instanceof SplashScreenPlugin) {
            ((SplashScreenPlugin) splash.getInstance()).hide(
                new PluginCall(null, "SplashScreen", PluginCall.CALLBACK_ID_DANGLING, "hide", new JSObject()) {
                    @Override
                    public void resolve() {
                        // no JS caller to answer
                    }
                }
            );
        } else {
            view.evaluateJavascript("window.Capacitor&&Capacitor.Plugins&&Capacitor.Plugins.SplashScreen&&Capacitor.Plugins.SplashScreen.hide()", null);
        }
    }

    private void signOut() {
        lock.stopListening();
        WebView view = getBridge().getWebView();
        view.evaluateJavascript(CLEAR_AUTH_JS, null);
        target = "login";
        if (onTargetPage(view)) {
            handler.postDelayed(() -> { hideSplash(view); lock.remove(); }, 350);
        } else {
            view.loadUrl(LOGIN_URL);
        }
    }

    // "1.1 (2)": versionName and versionCode of the installed build
    @SuppressWarnings("deprecation")
    private String installedVersionLabel() {
        try {
            android.content.pm.PackageInfo info = getPackageManager().getPackageInfo(getPackageName(), 0);
            return info.versionName;
        } catch (Exception e) {
            return "";
        }
    }

    // ---- lifecycle ----

    @Override
    public void onStart() {
        super.onStart();
        LauncherIcon.refresh(this);
        getBridge().getWebView().addJavascriptInterface(new Object() {
            @JavascriptInterface
            public void retry() {
                if (!isOnline()) {
                    runOnUiThread(() -> {
                        Toast.makeText(MainActivity.this, "لا يوجد اتصال بالإنترنت / No internet connection", Toast.LENGTH_SHORT).show();
                        retryFinished("offline");
                    });
                    return;
                }
                if (!retrying.compareAndSet(false, true)) return;
                // Ask the server in the background first: the app is only opened on a 2xx answer, so a
                // 5xx (or no answer) keeps the user on this page instead of flashing a broken site.
                new Thread(() -> {
                    int code = -1;
                    HttpURLConnection conn = null;
                    try {
                        conn = (HttpURLConnection) new URL(VISITS_URL).openConnection();
                        conn.setConnectTimeout(8000);
                        conn.setReadTimeout(8000);
                        conn.setRequestProperty("Cache-Control", "no-cache");
                        code = conn.getResponseCode();
                    } catch (Exception ignored) {
                        // unreachable: treated like a server error below
                    } finally {
                        if (conn != null) conn.disconnect();
                        retrying.set(false);
                    }
                    final boolean up = code >= 200 && code < 300;
                    runOnUiThread(() -> {
                        if (up) getBridge().getWebView().loadUrl(VISITS_URL);
                        else retryFinished("server");
                    });
                }).start();
            }

            @JavascriptInterface
            public String appVersion() {
                return installedVersionLabel();
            }

            @JavascriptInterface
            public void route(String destination) {
                runOnUiThread(() -> {
                    if (target != null) return;
                    WebView view = getBridge().getWebView();
                    if ("login".equals(destination)) {
                        signOutToLogin(view);
                    } else if (lock.available()) {
                        // a valid session: unlock it with biometrics before showing visits
                        // The splash is drawn on top of dialogs, so swap it for an overlay with the
                        // same logo, otherwise the fingerprint prompt is hidden behind it.
                        target = "visits";
                        lock.show(installedVersionLabel());
                        hideSplash(view);
                        lock.authenticate(() -> openVisits(view));
                    } else {
                        target = "visits";
                        openVisits(view);
                    }
                });
            }
        }, "EftkadNative");
    }

    // Tells the error page the check is over and the service is still not available (it re-enables its button).
    private void retryFinished(String reason) {
        getBridge().getWebView().evaluateJavascript("window.onRetryResult && window.onRetryResult('" + reason + "')", null);
    }

    private void signOutToLogin(WebView view) {
        target = "login";
        if (onTargetPage(view)) {
            handler.postDelayed(() -> { hideSplash(view); lock.remove(); }, 350);
        } else {
            view.loadUrl(LOGIN_URL);
        }
    }

    // In-app updates are offered only once the app is unlocked (see AppUpdater).
    private void checkForUpdate() {
        if (lock.isShowing() || lock.hasPendingUnlock()) return;
        updater.checkForUpdate();
        StoreUpdate.check(this); // Google Play builds only
    }

    // ---- location permission ----

    private static final int LOCATION_REQUEST_CODE = 4321;
    private boolean askedForLocation = false;

    /**
     * Asks for location once per launch, after the user has signed in / unlocked, so the system
     * dialog never lands on top of the fingerprint prompt. The visit form's "Use current location"
     * button (navigator.geolocation) is then granted by Capacitor's web chrome client without
     * asking again; if the user declined, that button still re-asks when it is tapped.
     */
    private void askForLocationOnce() {
        if (askedForLocation) return;
        askedForLocation = true;
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED) return;
        ActivityCompat.requestPermissions(this,
            new String[] { Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION },
            LOCATION_REQUEST_CODE);
    }

    private void openVisits(WebView view) {
        // give the page a moment to paint before the system dialog appears
        handler.postDelayed(this::askForLocationOnce, 1500);
        String link = pendingLink;
        pendingLink = null;
        if (link != null) {
            view.loadUrl(link);
        } else if (onTargetPage(view)) {
            handler.postDelayed(() -> { hideSplash(view); lock.remove(); }, 350);
        } else {
            view.loadUrl(VISITS_URL);
        }
    }

    @Override
    public void onStop() {
        super.onStop();
        // Write pending web storage/cookie changes (e.g. a just-cleared token) to disk before the
        // process can be killed.
        android.webkit.CookieManager.getInstance().flush();
        lock.onStop();
        if (!isChangingConfigurations()) LauncherIcon.apply(this);
        stoppedAt = System.currentTimeMillis();
    }

    // The site's service worker serves cached pages when offline, so the WebView never
    // reports a load error. Check connectivity natively and show the bundled offline page.
    // Also re-lock with biometrics when returning after a while in the background.
    @Override
    public void onResume() {
        super.onResume();
        final boolean relock = stoppedAt > 0 && "visits".equals(target) && splashHidden && !lock.isPrompting() && !lock.isShowing()
            && System.currentTimeMillis() - stoppedAt > RELOCK_AFTER_MS && lock.available();
        stoppedAt = 0;
        // back from the "install unknown apps" settings screen with the permission granted
        updater.resumePendingUpdate();
        if (!relock && lock.isShowing() && lock.hasPendingUnlock() && !lock.isPrompting() && lock.fingerprintEnrolled()) {
            lock.retryPendingUnlock();
        }
        if (relock) {
            lock.show(installedVersionLabel());
            lock.authenticate(() -> {
                lock.remove();
                checkForUpdate();
            });
        }
        // Ask again on every return, so closing Play's update screen does not skip the update
        if ("visits".equals(target) && splashHidden) handler.postDelayed(this::checkForUpdate, 1000);
        handler.postDelayed(() -> {
            if (!isOnline() && getBridge() != null) {
                getBridge().getWebView().loadUrl(OFFLINE_URL);
            }
        }, 400);
    }

    private boolean isOnline() {
        return Network.isOnline(this);
    }
}
