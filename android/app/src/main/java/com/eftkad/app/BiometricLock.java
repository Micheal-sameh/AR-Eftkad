package com.eftkad.app;

import static com.eftkad.app.LockScreenView.COLOR_ERROR;
import static com.eftkad.app.LockScreenView.COLOR_IDLE;
import static com.eftkad.app.LockScreenView.COLOR_OK;

import android.graphics.PorterDuff;
import android.hardware.fingerprint.FingerprintManager;
import android.os.CancellationSignal;
import android.os.Handler;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.biometric.BiometricManager;
import androidx.biometric.BiometricPrompt;
import androidx.core.content.ContextCompat;
import androidx.fragment.app.FragmentActivity;

/**
 * The biometric lock: the lock screen overlay and the fingerprint / face check behind it.
 * Lockout, "Use login" and the lock screen's Use login button all fall back to onSignOut.
 */
final class BiometricLock {

    private final FragmentActivity activity;
    private final Handler handler;
    private final Runnable onSignOut;
    private final Runnable onAbout;

    private boolean prompting = false;
    private View lockOverlay;
    // Set while the app is locked: what to run once the user passes the biometric check.
    private Runnable pendingUnlock = null;
    // The lock screen's own fingerprint UI (icon + status), driven by FingerprintManager.
    private ImageView fpIcon;
    private TextView fpStatus;
    private Button unlockButton;
    private CancellationSignal fpCancel;

    BiometricLock(FragmentActivity activity, Handler handler, Runnable onSignOut, Runnable onAbout) {
        this.activity = activity;
        this.handler = handler;
        this.onSignOut = onSignOut;
        this.onAbout = onAbout;
    }

    boolean isShowing() {
        return lockOverlay != null;
    }

    boolean isPrompting() {
        return prompting;
    }

    boolean hasPendingUnlock() {
        return pendingUnlock != null;
    }

    /** Asks again for the unlock still waiting (e.g. back in the foreground with the lock screen up). */
    void retryPendingUnlock() {
        authenticate(pendingUnlock);
    }

    boolean available() {
        return BiometricManager.from(activity).canAuthenticate(BiometricManager.Authenticators.BIOMETRIC_WEAK)
            == BiometricManager.BIOMETRIC_SUCCESS;
    }

    /** Asks for fingerprint/face. onUnlocked runs on success; any cancel/failure signs out to the login page. */
    void authenticate(Runnable onUnlocked) {
        if (prompting) return;
        pendingUnlock = onUnlocked;
        // Fingerprint: read straight from our own lock screen. Face-only phones use the system prompt.
        if (lockOverlay != null && fingerprintEnrolled()) {
            listenForFingerprint(onUnlocked);
            return;
        }
        prompting = true;
        BiometricPrompt prompt = new BiometricPrompt(activity, ContextCompat.getMainExecutor(activity),
            new BiometricPrompt.AuthenticationCallback() {
                @Override
                public void onAuthenticationSucceeded(@NonNull BiometricPrompt.AuthenticationResult result) {
                    prompting = false;
                    pendingUnlock = null;
                    onUnlocked.run();
                }

                @Override
                public void onAuthenticationError(int errorCode, @NonNull CharSequence errString) {
                    prompting = false;
                    if (errorCode == BiometricPrompt.ERROR_NEGATIVE_BUTTON
                        || errorCode == BiometricPrompt.ERROR_LOCKOUT
                        || errorCode == BiometricPrompt.ERROR_LOCKOUT_PERMANENT) {
                        // "Use login", or too many wrong attempts: fall back to a full sign-in
                        pendingUnlock = null;
                        onSignOut.run();
                    }
                    // otherwise (dismissed, system cancel): the lock screen stays up with its
                    // Unlock and Use login buttons, so the user can try again or sign in instead
                }
            });

        BiometricPrompt.PromptInfo info = new BiometricPrompt.PromptInfo.Builder()
            .setTitle("افتح إفتقاد / Unlock Eftkad")
            .setSubtitle("بصمتك أو وجهك / Fingerprint or face")
            .setNegativeButtonText("تسجيل الدخول بحساب / Use login")
            .setAllowedAuthenticators(BiometricManager.Authenticators.BIOMETRIC_WEAK)
            .setConfirmationRequired(false)
            .build();
        prompt.authenticate(info);
    }

    @SuppressWarnings("deprecation")
    boolean fingerprintEnrolled() {
        try {
            FingerprintManager fm = activity.getSystemService(FingerprintManager.class);
            return fm != null && fm.isHardwareDetected() && fm.hasEnrolledFingerprints();
        } catch (Exception e) {
            return false;
        }
    }

    private void setFpState(String text, int color, boolean showRetry) {
        if (fpStatus == null) return;
        fpStatus.setText(text);
        fpStatus.setTextColor(color);
        fpIcon.setColorFilter(color, PorterDuff.Mode.SRC_IN);
        unlockButton.setVisibility(showRetry ? View.VISIBLE : View.GONE);
    }

    void stopListening() {
        if (fpCancel != null) {
            fpCancel.cancel();
            fpCancel = null;
        }
        prompting = false;
    }

    /** The sensor must not stay claimed in the background; onResume listens again. */
    void onStop() {
        if (fpCancel != null) stopListening();
    }

    /** Listens for the fingerprint from the lock screen itself, so it shows our UI instead of the system popup. */
    @SuppressWarnings("deprecation")
    private void listenForFingerprint(Runnable onUnlocked) {
        FingerprintManager fm = activity.getSystemService(FingerprintManager.class);
        stopListening();
        prompting = true;
        fpCancel = new CancellationSignal();
        setFpState("المس مستشعر البصمة / Touch the fingerprint sensor", COLOR_IDLE, false);
        fm.authenticate(null, fpCancel, 0, new FingerprintManager.AuthenticationCallback() {
            @Override
            public void onAuthenticationSucceeded(FingerprintManager.AuthenticationResult result) {
                prompting = false;
                fpCancel = null;
                setFpState("تم / Unlocked", COLOR_OK, false);
                handler.postDelayed(() -> { pendingUnlock = null; onUnlocked.run(); }, 250);
            }

            @Override
            public void onAuthenticationFailed() {
                // a finger was read but not recognised: the sensor keeps listening
                setFpState("لم يتم التعرف على البصمة، حاول مرة أخرى / Not recognised, try again", COLOR_ERROR, false);
            }

            @Override
            public void onAuthenticationHelp(int helpCode, CharSequence helpString) {
                if (helpString != null) setFpState(helpString.toString(), COLOR_ERROR, false);
            }

            @Override
            public void onAuthenticationError(int errorCode, CharSequence errString) {
                prompting = false;
                fpCancel = null;
                if (errorCode == FingerprintManager.FINGERPRINT_ERROR_CANCELED) return; // we stopped it ourselves
                if (errorCode == FingerprintManager.FINGERPRINT_ERROR_LOCKOUT
                    || errorCode == FingerprintManager.FINGERPRINT_ERROR_LOCKOUT_PERMANENT) {
                    // too many wrong attempts: fall back to a full sign-in
                    pendingUnlock = null;
                    onSignOut.run();
                    return;
                }
                setFpState("حاول مرة أخرى / Try again", COLOR_ERROR, true);
            }
        }, null);
    }

    void show(String versionLabel) {
        if (lockOverlay != null) return;
        LockScreenView screen = new LockScreenView(activity,
            () -> { if (pendingUnlock != null) authenticate(pendingUnlock); },
            () -> { pendingUnlock = null; onSignOut.run(); },
            onAbout,
            versionLabel);
        fpIcon = screen.fpIcon;
        fpStatus = screen.fpStatus;
        unlockButton = screen.unlockButton;

        lockOverlay = screen.root;
        ((ViewGroup) activity.findViewById(android.R.id.content)).addView(lockOverlay,
            new ViewGroup.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
    }

    void remove() {
        stopListening();
        fpIcon = null;
        fpStatus = null;
        unlockButton = null;
        if (lockOverlay == null) return;
        ((ViewGroup) lockOverlay.getParent()).removeView(lockOverlay);
        lockOverlay = null;
    }
}
