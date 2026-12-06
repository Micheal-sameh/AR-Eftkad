package com.eftkad.app;

import static com.eftkad.app.DialogStyle.dialogCard;
import static com.eftkad.app.DialogStyle.dialogLogo;
import static com.eftkad.app.DialogStyle.dialogText;
import static com.eftkad.app.DialogStyle.dp;
import static com.eftkad.app.DialogStyle.styleDialogWindow;

import android.app.Activity;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.provider.Settings;
import android.view.Gravity;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.core.content.FileProvider;

import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.security.MessageDigest;

/**
 * In-app updates (OTA).
 * The site serves /app/version.json ({versionCode, versionName, url, sha256, notes, force}) and the
 * APK it points to (see scripts/publish-apk.mjs). When versionCode is newer than this build, the app
 * offers to download and install it, so the APK never has to be sent around again.
 */
final class AppUpdater {

    private static final String UPDATE_INFO_URL = MainActivity.BASE_URL + "/app/version.json";

    private final Activity activity;
    private boolean updateChecked = false;
    private JSONObject pendingUpdate = null; // waiting for the "install unknown apps" permission
    private AlertDialog updateDialog;

    AppUpdater(Activity activity) {
        this.activity = activity;
    }

    @SuppressWarnings("deprecation")
    private int installedVersionCode() {
        try {
            return activity.getPackageManager().getPackageInfo(activity.getPackageName(), 0).versionCode;
        } catch (Exception e) {
            return Integer.MAX_VALUE; // unknown: never offer an update
        }
    }

    void checkForUpdate() {
        if (!BuildConfig.IN_APP_UPDATE || updateChecked || !Network.isOnline(activity)) return;
        updateChecked = true;
        new Thread(() -> {
            try {
                // cache-buster: neither Cloudflare nor the site's service worker may answer with an old file
                HttpURLConnection c = (HttpURLConnection) new URL(UPDATE_INFO_URL + "?t=" + System.currentTimeMillis()).openConnection();
                c.setConnectTimeout(8000);
                c.setReadTimeout(8000);
                if (c.getResponseCode() != 200) return;
                StringBuilder sb = new StringBuilder();
                try (InputStream in = c.getInputStream()) {
                    byte[] buf = new byte[4096];
                    int n;
                    while ((n = in.read(buf)) > 0) sb.append(new String(buf, 0, n, "UTF-8"));
                }
                JSONObject info = new JSONObject(sb.toString());
                String apkUrl = info.optString("url", "");
                // only ever download from our own site
                if (info.getInt("versionCode") <= installedVersionCode() || !apkUrl.startsWith(MainActivity.BASE_URL + "/")) return;
                activity.runOnUiThread(() -> showUpdateDialog(info));
            } catch (Exception ignored) {
                // no update info reachable: carry on silently
            }
        }).start();
    }

    /** Back from the "install unknown apps" settings screen with the permission granted. */
    void resumePendingUpdate() {
        if (pendingUpdate != null && canInstallPackages()) startUpdate(pendingUpdate);
    }

    private void showUpdateDialog(JSONObject info) {
        if (activity.isFinishing() || updateDialog != null) return;
        boolean force = info.optBoolean("force", false);
        String notes = info.optString("notes", "");

        LinearLayout card = dialogCard(activity);
        card.addView(dialogLogo(activity));
        card.addView(dialogText(activity, "تحديث جديد / Update available", 18, "#263547", true, 14));

        TextView chip = dialogText(activity, "v" + info.optString("versionName"), 13, "#3F5D6D", true, 10);
        GradientDrawable chipBg = new GradientDrawable();
        chipBg.setColor(Color.parseColor("#E6EDEF"));
        chipBg.setCornerRadius(dp(activity, 20));
        chip.setBackground(chipBg);
        chip.setPadding(dp(activity, 14), dp(activity, 5), dp(activity, 14), dp(activity, 5));
        LinearLayout.LayoutParams chipLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        chipLp.gravity = Gravity.CENTER_HORIZONTAL;
        card.addView(chip, chipLp);

        if (!notes.isEmpty()) card.addView(dialogText(activity, notes, 14, "#263547", false, 14));
        card.addView(dialogText(activity, "لأفضل تجربة، حدّث التطبيق الآن.\nUpdate Eftkad now for the best experience.", 13, "#647080", false, 14));

        AlertDialog dialog = new AlertDialog.Builder(activity).setView(card).setCancelable(!force).create();

        Button update = new Button(activity);
        update.setText("تحديث / Update");
        update.setAllCaps(false);
        update.setTextColor(Color.WHITE);
        update.setTextSize(16);
        update.setTypeface(Typeface.DEFAULT_BOLD);
        GradientDrawable btnBg = new GradientDrawable();
        btnBg.setColor(Color.parseColor("#3F5D6D"));
        btnBg.setCornerRadius(dp(activity, 14));
        update.setBackground(btnBg);
        update.setOnClickListener(v -> { updateDialog = null; dialog.dismiss(); startUpdate(info); });
        LinearLayout.LayoutParams updateLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(activity, 50));
        updateLp.topMargin = dp(activity, 20);
        card.addView(update, updateLp);

        if (!force) {
            Button later = new Button(activity);
            later.setText("لاحقاً / Later");
            later.setAllCaps(false);
            later.setTextColor(Color.parseColor("#647080"));
            later.setTextSize(14);
            later.setBackgroundColor(Color.TRANSPARENT);
            later.setOnClickListener(v -> dialog.dismiss());
            card.addView(later, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(activity, 46)));
        }

        updateDialog = dialog;
        dialog.setOnDismissListener(d -> updateDialog = null);
        dialog.show();
        styleDialogWindow(activity, dialog);
    }

    // Before Android 8 there is no per-app "install unknown apps" switch (one global setting instead)
    private boolean canInstallPackages() {
        return android.os.Build.VERSION.SDK_INT < android.os.Build.VERSION_CODES.O || activity.getPackageManager().canRequestPackageInstalls();
    }

    private void startUpdate(JSONObject info) {
        // Android asks the user to allow installs from this app once.
        if (!canInstallPackages()) {
            pendingUpdate = info;
            Toast.makeText(activity, "اسمح بالتثبيت من هذا التطبيق ثم ارجع / Allow installs from this app, then come back", Toast.LENGTH_LONG).show();
            activity.startActivity(new Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:" + activity.getPackageName())));
            return;
        }
        pendingUpdate = null;

        LinearLayout card = dialogCard(activity);
        card.setPadding(dp(activity, 24), dp(activity, 24), dp(activity, 24), dp(activity, 24));
        card.addView(dialogLogo(activity));
        card.addView(dialogText(activity, "جاري التحميل / Downloading", 17, "#263547", true, 4));
        TextView pct = dialogText(activity, "0%", 14, "#647080", false, 10);
        card.addView(pct);
        android.widget.ProgressBar bar = new android.widget.ProgressBar(activity, null, android.R.attr.progressBarStyleHorizontal);
        bar.setMax(100);
        bar.setProgressTintList(android.content.res.ColorStateList.valueOf(Color.parseColor("#3F5D6D")));
        bar.setProgressBackgroundTintList(android.content.res.ColorStateList.valueOf(Color.parseColor("#E6EDEF")));
        LinearLayout.LayoutParams barLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(activity, 8));
        barLp.topMargin = dp(activity, 12);
        card.addView(bar, barLp);
        AlertDialog progress = new AlertDialog.Builder(activity).setView(card).setCancelable(false).create();
        progress.show();
        styleDialogWindow(activity, progress);

        new Thread(() -> {
            try {
                File dir = new File(activity.getCacheDir(), "updates");
                if (!dir.exists() && !dir.mkdirs()) throw new Exception("no cache dir");
                File apk = new File(dir, "eftkad.apk");
                HttpURLConnection c = (HttpURLConnection) new URL(info.getString("url")).openConnection();
                c.setConnectTimeout(15000);
                c.setReadTimeout(30000);
                long total = c.getContentLengthLong();
                MessageDigest sha = MessageDigest.getInstance("SHA-256");
                try (InputStream in = c.getInputStream(); OutputStream out = new FileOutputStream(apk)) {
                    byte[] buf = new byte[16384];
                    long done = 0;
                    int last = -1, n;
                    while ((n = in.read(buf)) > 0) {
                        out.write(buf, 0, n);
                        sha.update(buf, 0, n);
                        done += n;
                        int pct0 = total > 0 ? (int) (done * 100 / total) : -1;
                        if (pct0 != last) {
                            last = pct0;
                            final String text = pct0 >= 0 ? pct0 + "%" : "…";
                            final int shown = Math.max(pct0, 0);
                            activity.runOnUiThread(() -> { pct.setText(text); bar.setProgress(shown); });
                        }
                    }
                }
                // refuse a corrupted or swapped file
                StringBuilder hex = new StringBuilder();
                for (byte x : sha.digest()) hex.append(String.format("%02x", x));
                String expected = info.optString("sha256", "");
                if (!expected.isEmpty() && !expected.equalsIgnoreCase(hex.toString())) throw new Exception("checksum mismatch");

                activity.runOnUiThread(() -> {
                    progress.dismiss();
                    Uri uri = FileProvider.getUriForFile(activity, activity.getPackageName() + ".fileprovider", apk);
                    Intent install = new Intent(Intent.ACTION_VIEW)
                        .setDataAndType(uri, "application/vnd.android.package-archive")
                        .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION | Intent.FLAG_ACTIVITY_NEW_TASK);
                    activity.startActivity(install);
                });
            } catch (Exception e) {
                activity.runOnUiThread(() -> {
                    progress.dismiss();
                    Toast.makeText(activity, "تعذر التحديث، حاول لاحقاً / Update failed, try again later", Toast.LENGTH_LONG).show();
                });
            }
        }).start();
    }
}
