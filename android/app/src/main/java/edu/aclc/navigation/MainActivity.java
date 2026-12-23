package edu.aclc.navigation;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.webkit.CookieManager;
import android.webkit.PermissionRequest;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Toast;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends Activity {
    private static final String LAST_UPDATE_CHECK_KEY = "last_update_check";
    private static final int CAMERA_PERMISSION_REQUEST = 41;
    private static final long UPDATE_CHECK_INTERVAL_MS = 6 * 60 * 60 * 1000L;

    private WebView webView;
    private PermissionRequest pendingCameraRequest;
    private String campusHost;
    private String campusSiteUrl;
    private boolean updateCheckInProgress;
    private boolean updateCheckRequested;
    private final Handler mainHandler = new Handler(Looper.getMainLooper());
    private final ExecutorService updateExecutor = Executors.newSingleThreadExecutor();
    private final Runnable periodicUpdateCheck = new Runnable() {
        @Override
        public void run() {
            if (webView != null && campusSiteUrl != null) {
                checkForAppUpdate(campusSiteUrl);
                mainHandler.postDelayed(this, UPDATE_CHECK_INTERVAL_MS);
            }
        }
    };

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getWindow().setStatusBarColor(Color.rgb(37, 45, 130));
        getWindow().setNavigationBarColor(Color.rgb(37, 45, 130));

        showCampus(BuildConfig.CAMPUS_SITE_URL);
    }

    private void showCampus(String url) {
        campusHost = Uri.parse(url).getHost();
        campusSiteUrl = url;
        webView = new WebView(this);
        webView.getSettings().setJavaScriptEnabled(true);
        webView.getSettings().setDomStorageEnabled(true);
        webView.getSettings().setMediaPlaybackRequiresUserGesture(false);
        webView.setWebViewClient(new WebViewClient() {
            @Override
            public void onPageFinished(WebView view, String pageUrl) {
                Uri pageUri = Uri.parse(pageUrl);
                if (pageUri.getHost() != null && pageUri.getHost().equalsIgnoreCase(campusHost)) {
                    checkForAppUpdate(campusSiteUrl);
                }
            }

            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri target = request.getUrl();
                if (target.getHost() != null
                        && target.getHost().equalsIgnoreCase(Uri.parse(url).getHost())
                        && ("http".equals(target.getScheme()) || "https".equals(target.getScheme()))) {
                    return false;
                }
                Toast.makeText(MainActivity.this, "This link is outside the campus website.", Toast.LENGTH_SHORT).show();
                return true;
            }
        });
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(PermissionRequest request) {
                runOnUiThread(() -> handleWebPermission(request));
            }
        });

        setContentView(webView);
        webView.loadUrl(url);
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (webView != null && campusSiteUrl != null) {
            checkForAppUpdate(campusSiteUrl);
            mainHandler.removeCallbacks(periodicUpdateCheck);
            mainHandler.postDelayed(periodicUpdateCheck, UPDATE_CHECK_INTERVAL_MS);
        }
    }

    @Override
    protected void onPause() {
        mainHandler.removeCallbacks(periodicUpdateCheck);
        super.onPause();
    }

    private void checkForAppUpdate(String siteUrl) {
        long lastCheck = getPreferences(MODE_PRIVATE).getLong(LAST_UPDATE_CHECK_KEY, 0);
        if (updateCheckInProgress) {
            updateCheckRequested = true;
            return;
        }
        if (System.currentTimeMillis() - lastCheck < UPDATE_CHECK_INTERVAL_MS) {
            return;
        }

        updateCheckRequested = false;
        updateCheckInProgress = true;
        updateExecutor.execute(() -> {
            UpdateInfo update = null;
            try {
                update = fetchUpdateInfo(siteUrl);
            } catch (IOException | JSONException error) {
                android.util.Log.w("CampusAppUpdate", "Unable to check for app updates.", error);
            }

            UpdateInfo checkedUpdate = update;
            mainHandler.post(() -> {
                updateCheckInProgress = false;
                if (checkedUpdate == null || isFinishing() || isDestroyed()) {
                    if (checkedUpdate == null && updateCheckRequested && !isFinishing() && !isDestroyed()) {
                        checkForAppUpdate(campusSiteUrl);
                    }
                    return;
                }

                getPreferences(MODE_PRIVATE).edit()
                        .putLong(LAST_UPDATE_CHECK_KEY, System.currentTimeMillis())
                        .apply();
                if (checkedUpdate.available && checkedUpdate.versionCode > BuildConfig.VERSION_CODE) {
                    showUpdateDialog(checkedUpdate);
                }
            });
        });
    }

    private UpdateInfo fetchUpdateInfo(String siteUrl) throws IOException, JSONException {
        Uri endpoint = resolveSitePath(siteUrl, "app_update.php");
        HttpURLConnection connection = (HttpURLConnection) new URL(endpoint.toString()).openConnection();
        connection.setRequestMethod("GET");
        connection.setConnectTimeout(10000);
        connection.setReadTimeout(10000);
        connection.setRequestProperty("Accept", "application/json");
        String cookies = CookieManager.getInstance().getCookie(siteUrl);
        if (cookies != null && !cookies.isEmpty()) {
            connection.setRequestProperty("Cookie", cookies);
        }
        try {
            int responseCode = connection.getResponseCode();
            if (responseCode != HttpURLConnection.HTTP_OK) {
                throw new IOException("App update endpoint returned HTTP " + responseCode);
            }

            StringBuilder response = new StringBuilder();
            try (InputStream input = connection.getInputStream();
                 BufferedReader reader = new BufferedReader(new InputStreamReader(input, StandardCharsets.UTF_8))) {
                String line;
                while ((line = reader.readLine()) != null) {
                    response.append(line);
                }
            }

            JSONObject payload = new JSONObject(response.toString());
            if (!payload.optBoolean("available", false)) {
                return UpdateInfo.unavailable();
            }

            int versionCode = payload.getInt("version_code");
            String versionName = payload.getString("version_name");
            String apkPath = payload.getString("apk_path");
            if (versionCode < 1 || versionName.trim().isEmpty()
                    || !apkPath.matches("downloads/[A-Za-z0-9._-]+\\.apk")) {
                throw new JSONException("App update metadata is invalid.");
            }

            String releaseNotes = payload.optString("release_notes", "").trim();
            return new UpdateInfo(versionCode, versionName, releaseNotes, resolveSitePath(siteUrl, apkPath));
        } finally {
            connection.disconnect();
        }
    }

    private Uri resolveSitePath(String siteUrl, String relativePath) {
        Uri base = Uri.parse(siteUrl);
        String basePath = base.getPath();
        if (basePath == null || basePath.isEmpty()) {
            basePath = "/";
        } else if (!basePath.endsWith("/")) {
            basePath += "/";
        }
        return base.buildUpon()
                .clearQuery()
                .fragment(null)
                .path(basePath + relativePath)
                .build();
    }

    private void showUpdateDialog(UpdateInfo update) {
        String message = getString(R.string.update_message, update.versionName);
        if (!update.releaseNotes.isEmpty()) {
            message += "\n\n" + update.releaseNotes;
        }
        new AlertDialog.Builder(this)
                .setTitle(R.string.update_available)
                .setMessage(message)
                .setPositiveButton(R.string.download_update, (dialog, which) -> {
                    try {
                        startActivity(new Intent(Intent.ACTION_VIEW, update.apkUri));
                    } catch (ActivityNotFoundException error) {
                        android.util.Log.w("CampusAppUpdate", "No app can open the APK download URL.", error);
                        Toast.makeText(this, R.string.update_download_error, Toast.LENGTH_LONG).show();
                    }
                })
                .setNegativeButton(R.string.update_later, null)
                .show();
    }

    private static final class UpdateInfo {
        final boolean available;
        final int versionCode;
        final String versionName;
        final String releaseNotes;
        final Uri apkUri;

        UpdateInfo(int versionCode, String versionName, String releaseNotes, Uri apkUri) {
            this.available = true;
            this.versionCode = versionCode;
            this.versionName = versionName;
            this.releaseNotes = releaseNotes;
            this.apkUri = apkUri;
        }

        private UpdateInfo() {
            this.available = false;
            this.versionCode = 0;
            this.versionName = "";
            this.releaseNotes = "";
            this.apkUri = null;
        }

        static UpdateInfo unavailable() {
            return new UpdateInfo();
        }
    }

    private void handleWebPermission(PermissionRequest request) {
        Uri origin = request.getOrigin();
        if (origin == null || origin.getHost() == null || !origin.getHost().equalsIgnoreCase(campusHost)) {
            request.deny();
            return;
        }
        boolean requestsCamera = false;
        for (String resource : request.getResources()) {
            if (PermissionRequest.RESOURCE_VIDEO_CAPTURE.equals(resource)) {
                requestsCamera = true;
                break;
            }
        }
        if (!requestsCamera) {
            request.deny();
            return;
        }
        if (checkSelfPermission(Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
            request.grant(request.getResources());
            return;
        }
        pendingCameraRequest = request;
        requestPermissions(new String[]{Manifest.permission.CAMERA}, CAMERA_PERMISSION_REQUEST);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode != CAMERA_PERMISSION_REQUEST || pendingCameraRequest == null) return;
        if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
            pendingCameraRequest.grant(pendingCameraRequest.getResources());
        } else {
            pendingCameraRequest.deny();
        }
        pendingCameraRequest = null;
    }

    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    @Override
    protected void onDestroy() {
        mainHandler.removeCallbacks(periodicUpdateCheck);
        updateExecutor.shutdownNow();
        if (webView != null) {
            webView.destroy();
            webView = null;
        }
        super.onDestroy();
    }

}
