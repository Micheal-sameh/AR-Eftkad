package com.eftkad.app;

import android.content.Context;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.appcompat.app.AlertDialog;

/** Dialog styling (same palette as the site: warm surface, slate-blue primary, rounded corners). */
final class DialogStyle {

    private DialogStyle() {
    }

    static int dp(Context context, int v) {
        return Math.round(v * context.getResources().getDisplayMetrics().density);
    }

    static LinearLayout dialogCard(Context context) {
        LinearLayout card = new LinearLayout(context);
        card.setOrientation(LinearLayout.VERTICAL);
        card.setPadding(dp(context, 24), dp(context, 24), dp(context, 24), dp(context, 14));
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(Color.parseColor("#FFFEFA"));
        bg.setCornerRadius(dp(context, 22));
        card.setBackground(bg);
        return card;
    }

    static ImageView dialogLogo(Context context) {
        ImageView logo = new ImageView(context);
        logo.setImageResource(LauncherIcon.resource(context));
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(dp(context, 64), dp(context, 64));
        lp.gravity = Gravity.CENTER_HORIZONTAL;
        lp.bottomMargin = dp(context, 14);
        logo.setLayoutParams(lp);
        return logo;
    }

    static TextView dialogText(Context context, String text, int sp, String color, boolean bold, int topMarginDp) {
        TextView t = new TextView(context);
        t.setText(text);
        t.setTextSize(sp);
        t.setTextColor(Color.parseColor(color));
        t.setGravity(Gravity.CENTER);
        t.setTextDirection(View.TEXT_DIRECTION_LOCALE);
        if (bold) t.setTypeface(Typeface.DEFAULT_BOLD);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.topMargin = dp(context, topMarginDp);
        t.setLayoutParams(lp);
        return t;
    }

    static void styleDialogWindow(Context context, AlertDialog dialog) {
        if (dialog.getWindow() == null) return;
        dialog.getWindow().setBackgroundDrawable(new android.graphics.drawable.ColorDrawable(Color.TRANSPARENT));
        dialog.getWindow().setLayout(Math.min(dp(context, 340), context.getResources().getDisplayMetrics().widthPixels - dp(context, 40)), ViewGroup.LayoutParams.WRAP_CONTENT);
    }
}
