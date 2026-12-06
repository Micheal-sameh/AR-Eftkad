package com.eftkad.app;

/** JavaScript snippets the activity runs inside the site's web view. */
final class WebScripts {

    private WebScripts() {
    }

    // Loads a URL into the About Church page's frame (#cw-frame).
    static final String LOAD_IN_FRAME_JS =
        "(function(u){var f=document.getElementById('cw-frame');if(f)f.src=u;})(__URL__)";

    // Runs inside the site page: is there a token, and does the API still accept it?
    // A rejected token is cleared so the site doesn't bounce visits -> login afterwards.
    static final String CHECK_AUTH_JS =
        "(async function(){"
            + "var t=localStorage.getItem('eftkad_token');"
            + "if(!t){EftkadNative.route('login');return;}"
            + "try{"
            + "var r=await fetch('/api/user',{headers:{Accept:'application/json',Authorization:'Bearer '+t}});"
            + "if(r.status===401){localStorage.removeItem('eftkad_token');localStorage.removeItem('eftkad_user');EftkadNative.route('login');}"
            // Keep the user this check just fetched, so the page's Eftkad.syncUser doesn't fetch /api/user again.
            + "else{if(r.ok){try{var j=await r.json(),u=j&&(j.data||j);"
            + "if(u&&u.id){localStorage.setItem('eftkad_user',JSON.stringify(u));sessionStorage.setItem('eftkad_user_synced','1');}}catch(e){}}"
            + "EftkadNative.route('visits');}"
            + "}catch(e){EftkadNative.route('visits');}"
            + "})();";

    // True when the loaded page is a server-error page rather than the app: Cloudflare's "502: Bad
    // gateway" family (title "host | 502: ...", element #cf-error-details) or nginx's own 5xx page.
    static final String SERVER_ERROR_PAGE_JS =
        "(function(){var t=document.title||'';"
            + "return /(^|\\|)\\s*5\\d\\d\\b/.test(t)"
            + "||/Bad gateway|Gateway time-?out|Service Unavailable|Web server is down|Host Error/i.test(t)"
            + "||!!document.getElementById('cf-error-details');})()";

    static final String CLEAR_AUTH_JS =
        "localStorage.removeItem('eftkad_token');localStorage.removeItem('eftkad_user');";
}
