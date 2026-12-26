package com.eftkad.app;

import android.app.Activity;

import com.google.android.play.core.appupdate.AppUpdateManager;
import com.google.android.play.core.appupdate.AppUpdateManagerFactory;
import com.google.android.play.core.appupdate.AppUpdateOptions;
import com.google.android.play.core.install.model.AppUpdateType;
import com.google.android.play.core.install.model.UpdateAvailability;

/**
 * Forced updates for the Google Play build: when Play has a newer version, its full-screen update is
 * shown. Google does the download and install. (The website APK has its own updater, AppUpdater.)
 */
final class StoreUpdate {

    private static final int REQUEST_CODE = 4322;

    private StoreUpdate() {
    }

    static void check(Activity activity) {
        AppUpdateManager manager = AppUpdateManagerFactory.create(activity);
        // Fails quietly when offline or when the app was not installed from Play.
        manager.getAppUpdateInfo().addOnSuccessListener(info -> {
            if (activity.isFinishing() || activity.isDestroyed()) return;
            int availability = info.updateAvailability();
            // the second case resumes an update that was started and then left
            boolean wanted = availability == UpdateAvailability.UPDATE_AVAILABLE
                || availability == UpdateAvailability.DEVELOPER_TRIGGERED_UPDATE_IN_PROGRESS;
            if (!wanted || !info.isUpdateTypeAllowed(AppUpdateType.IMMEDIATE)) return;
            try {
                manager.startUpdateFlowForResult(info, activity,
                    AppUpdateOptions.newBuilder(AppUpdateType.IMMEDIATE).build(), REQUEST_CODE);
            } catch (Exception ignored) {
                // asked again the next time the app comes to the front
            }
        });
    }
}
