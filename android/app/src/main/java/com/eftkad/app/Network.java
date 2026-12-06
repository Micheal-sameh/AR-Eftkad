package com.eftkad.app;

import android.content.Context;
import android.net.ConnectivityManager;
import android.net.NetworkInfo;

final class Network {

    private Network() {
    }

    static boolean isOnline(Context context) {
        ConnectivityManager cm = (ConnectivityManager) context.getSystemService(Context.CONNECTIVITY_SERVICE);
        NetworkInfo info = cm == null ? null : cm.getActiveNetworkInfo();
        return info != null && info.isConnected();
    }
}
