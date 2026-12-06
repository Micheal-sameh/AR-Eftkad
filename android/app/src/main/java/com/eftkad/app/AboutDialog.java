package com.eftkad.app;

import static com.eftkad.app.DialogStyle.dp;

import android.app.Dialog;
import android.content.Context;
import android.graphics.Color;
import android.graphics.drawable.GradientDrawable;
import android.view.Gravity;
import android.view.ViewGroup;
import android.webkit.WebView;
import android.widget.FrameLayout;
import android.widget.TextView;

/** Public About page (no sign-in needed), shown full screen over the lock screen with a close button. */
final class AboutDialog {

    private AboutDialog() {
    }

    static void show(Context context, String url) {
        Dialog dialog = new Dialog(context, android.R.style.Theme_Black_NoTitleBar_Fullscreen);
        FrameLayout box = new FrameLayout(context);
        box.setBackgroundColor(Color.WHITE);

        WebView web = new WebView(context);
        web.getSettings().setJavaScriptEnabled(true);
        web.getSettings().setDomStorageEnabled(true);
        web.setWebViewClient(new android.webkit.WebViewClient());
        web.loadUrl(url);
        box.addView(web, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        // small round close button floating over the page (top corner, below the status bar)
        TextView close = new TextView(context);
        close.setText("✕");
        close.setTextSize(18);
        close.setTextColor(Color.WHITE);
        close.setGravity(Gravity.CENTER);
        GradientDrawable closeBg = new GradientDrawable();
        closeBg.setShape(GradientDrawable.OVAL);
        closeBg.setColor(Color.parseColor("#99263547"));
        close.setBackground(closeBg);
        close.setContentDescription("إغلاق / Close");
        close.setOnClickListener(v -> dialog.dismiss());
        FrameLayout.LayoutParams closeParams = new FrameLayout.LayoutParams(dp(context, 44), dp(context, 44), Gravity.TOP | Gravity.END);
        closeParams.topMargin = dp(context, 32);
        closeParams.setMarginEnd(dp(context, 16));
        box.addView(close, closeParams);

        dialog.setContentView(box);
        dialog.setOnDismissListener(d -> web.destroy());
        dialog.show();
    }
}
