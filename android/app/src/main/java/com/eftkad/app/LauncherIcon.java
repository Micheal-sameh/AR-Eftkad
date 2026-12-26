package com.eftkad.app;

import android.content.ComponentName;
import android.content.Context;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;

import org.json.JSONObject;

import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;

/**
 * The seasonal launcher icon. The site serves /branding.json ({christmasIcon}) from its CHRISTMAS_ICON
 * flag; the app remembers the answer and switches between the two launcher aliases in the manifest.
 */
final class LauncherIcon {

    private static final String FLAGS_URL = MainActivity.BASE_URL + "/branding.json";
    private static final String PREFS = "branding";
    private static final String KEY = "christmasIcon";
    // Spelled out: the play flavor's applicationId differs from the Java package the aliases live in.
    private static final String DEFAULT_ALIAS = "com.eftkad.app.LauncherDefault";
    private static final String CHRISTMAS_ALIAS = "com.eftkad.app.LauncherChristmas";

    private LauncherIcon() {
    }

    /** The launcher icon the site currently asks for, for use inside the app (dialogs). */
    static int resource(Context context) {
        return prefs(context).getBoolean(KEY, false) ? R.mipmap.ic_launcher_christmas : R.mipmap.ic_launcher;
    }

    /** Asks the site for the flag. An unreachable site or a bad answer keeps the last known value. */
    static void refresh(Context context) {
        Context app = context.getApplicationContext();
        if (!Network.isOnline(app)) return;
        new Thread(() -> {
            HttpURLConnection c = null;
            try {
                c = (HttpURLConnection) new URL(FLAGS_URL + "?t=" + System.currentTimeMillis()).openConnection();
                c.setConnectTimeout(8000);
                c.setReadTimeout(8000);
                if (c.getResponseCode() != 200) return;
                byte[] buf = new byte[1024];
                StringBuilder body = new StringBuilder();
                try (InputStream in = c.getInputStream()) {
                    int n;
                    while ((n = in.read(buf)) > 0) body.append(new String(buf, 0, n, "UTF-8"));
                }
                prefs(app).edit().putBoolean(KEY, new JSONObject(body.toString()).getBoolean(KEY)).apply();
            } catch (Exception ignored) {
                // try again next launch
            } finally {
                if (c != null) c.disconnect();
            }
        }).start();
    }

    /**
     * Switches the launcher icon if it differs from the remembered flag. Called when the app goes to
     * the background, because some phones close the app while its launcher entry changes.
     */
    static void apply(Context context) {
        boolean christmas = prefs(context).getBoolean(KEY, false);
        // the new entry first, so there is never a moment without a launcher icon
        setEnabled(context, christmas ? CHRISTMAS_ALIAS : DEFAULT_ALIAS, true);
        setEnabled(context, christmas ? DEFAULT_ALIAS : CHRISTMAS_ALIAS, false);
    }

    private static void setEnabled(Context context, String alias, boolean enabled) {
        PackageManager pm = context.getPackageManager();
        ComponentName name = new ComponentName(context, alias);
        int current = pm.getComponentEnabledSetting(name);
        // "default" means as written in the manifest: only the default alias starts enabled
        boolean isEnabled = current == PackageManager.COMPONENT_ENABLED_STATE_ENABLED
            || (current == PackageManager.COMPONENT_ENABLED_STATE_DEFAULT && DEFAULT_ALIAS.equals(alias));
        if (isEnabled == enabled) return;
        pm.setComponentEnabledSetting(name,
            enabled ? PackageManager.COMPONENT_ENABLED_STATE_ENABLED : PackageManager.COMPONENT_ENABLED_STATE_DISABLED,
            PackageManager.DONT_KILL_APP);
    }

    private static SharedPreferences prefs(Context context) {
        return context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
    }
}
