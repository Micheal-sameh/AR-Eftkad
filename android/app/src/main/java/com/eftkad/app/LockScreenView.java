package com.eftkad.app;

import static com.eftkad.app.DialogStyle.dp;

import android.content.Context;
import android.graphics.Color;
import android.graphics.PorterDuff;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;

/**
 * The biometric lock screen's views: the splash logo on white, the fingerprint icon and status,
 * and the Try again / Use login / About buttons. The activity owns when it is shown and what the
 * buttons do.
 */
final class LockScreenView {

    static final int COLOR_IDLE = Color.parseColor("#3F5D6D");
    static final int COLOR_ERROR = Color.parseColor("#C0392B");
    static final int COLOR_OK = Color.parseColor("#2E7D32");

    final FrameLayout root;
    final ImageView fpIcon;
    final TextView fpStatus;
    final Button unlockButton;

    LockScreenView(Context context, Runnable onUnlock, Runnable onUseLogin, Runnable onAbout, String versionLabel) {
        root = new FrameLayout(context);
        root.setBackgroundColor(Color.WHITE);
        root.setClickable(true);

        // the logo on white (same image as the splash), shown behind the fingerprint prompt
        ImageView logo = new ImageView(context);
        logo.setImageResource(R.drawable.splash);
        logo.setScaleType(ImageView.ScaleType.CENTER_CROP);
        root.addView(logo, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        // Unlock / Use login: what's left on screen when the fingerprint prompt is dismissed
        Button unlock = new Button(context);
        unlock.setText("فتح / Unlock");
        unlock.setAllCaps(false);
        unlock.setTextColor(Color.WHITE);
        unlock.setTextSize(16);
        unlock.setTypeface(Typeface.DEFAULT_BOLD);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(Color.parseColor("#3F5D6D"));
        bg.setCornerRadius(dp(context, 14));
        unlock.setBackground(bg);
        unlock.setOnClickListener(v -> onUnlock.run());
        unlockButton = unlock;
        unlock.setText("حاول مرة أخرى / Try again");
        unlock.setVisibility(View.GONE);

        fpIcon = new ImageView(context);
        fpIcon.setImageResource(R.drawable.ic_fingerprint);
        fpIcon.setColorFilter(COLOR_IDLE, PorterDuff.Mode.SRC_IN);
        fpStatus = new TextView(context);
        fpStatus.setTextSize(15);
        fpStatus.setGravity(Gravity.CENTER);
        fpStatus.setTextColor(COLOR_IDLE);

        Button login = new Button(context);
        login.setText("تسجيل الدخول بحساب / Use login");
        login.setAllCaps(false);
        login.setTextColor(Color.parseColor("#647080"));
        login.setTextSize(14);
        login.setBackgroundColor(Color.TRANSPARENT);
        login.setOnClickListener(v -> onUseLogin.run());

        Button about = new Button(context);
        about.setText("عن التطبيق / About");
        about.setAllCaps(false);
        about.setTextColor(Color.parseColor("#647080"));
        about.setTextSize(14);
        about.setBackgroundColor(Color.TRANSPARENT);
        about.setOnClickListener(v -> onAbout.run());

        LinearLayout actions = new LinearLayout(context);
        actions.setOrientation(LinearLayout.VERTICAL);
        actions.setGravity(Gravity.CENTER_HORIZONTAL);
        actions.addView(fpIcon, new LinearLayout.LayoutParams(dp(context, 72), dp(context, 72)));
        LinearLayout.LayoutParams statusParams = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        statusParams.topMargin = dp(context, 12);
        statusParams.bottomMargin = dp(context, 16);
        actions.addView(fpStatus, statusParams);
        actions.addView(unlock, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(context, 52)));
        LinearLayout.LayoutParams loginParams = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(context, 48));
        loginParams.topMargin = dp(context, 8);
        actions.addView(login, loginParams);
        actions.addView(about, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(context, 48)));

        FrameLayout.LayoutParams actionsParams = new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT, Gravity.BOTTOM);
        actionsParams.setMargins(dp(context, 32), 0, dp(context, 32), dp(context, 40));
        root.addView(actions, actionsParams);

        // build number, small and centred at the bottom of the splash-looking lock screen
        TextView version = new TextView(context);
        version.setText(versionLabel);
        version.setTextSize(12);
        version.setTextColor(Color.parseColor("#647080"));
        version.setGravity(Gravity.CENTER);
        root.addView(version, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT, Gravity.BOTTOM));
        ((FrameLayout.LayoutParams) version.getLayoutParams()).bottomMargin = dp(context, 14);
    }
}
