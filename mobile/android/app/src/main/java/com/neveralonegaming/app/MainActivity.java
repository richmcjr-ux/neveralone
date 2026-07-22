package com.neveralonegaming.app;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.TextView;

public final class MainActivity extends Activity {
    private static final String APP_URL = "https://neveralonegaming.com/app/";
    private static final String ALLOWED_HOST = "neveralonegaming.com";
    private static final String WORDPRESS_LOGIN_PATH = "/wp-login.php";

    private FrameLayout root;
    private WebView webView;
    private View errorView;
    private boolean logoutInProgress;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        root = new FrameLayout(this);
        setContentView(root);

        createWebView();
        createErrorView();
        showWebView();

        webView.loadUrl(APP_URL);
    }

    @Override
    protected void onPause() {
        flushCookies();
        super.onPause();
    }

    @Override
    protected void onStop() {
        flushCookies();
        super.onStop();
    }

    @Override
    protected void onDestroy() {
        flushCookies();

        if (webView != null) {
            webView.stopLoading();
            webView.setWebViewClient(null);
            root.removeView(webView);
            webView.destroy();
        }

        super.onDestroy();
    }

    @SuppressLint("SetJavaScriptEnabled")
    private void createWebView() {
        webView = new WebView(this);
        webView.setBackgroundColor(Color.rgb(5, 10, 24));
        webView.setLayoutParams(new FrameLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.MATCH_PARENT
        ));

        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setLoadsImagesAutomatically(true);
        settings.setCacheMode(WebSettings.LOAD_DEFAULT);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setSafeBrowsingEnabled(true);
        settings.setSupportMultipleWindows(false);
        settings.setJavaScriptCanOpenWindowsAutomatically(false);
        settings.setMediaPlaybackRequiresUserGesture(true);

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(webView, false);

        webView.setWebViewClient(new NeverAloneWebViewClient());
        root.addView(webView);
    }

    private void createErrorView() {
        LinearLayout container = new LinearLayout(this);
        container.setOrientation(LinearLayout.VERTICAL);
        container.setGravity(Gravity.CENTER);
        container.setPadding(48, 48, 48, 48);
        container.setBackgroundColor(Color.rgb(5, 10, 24));
        container.setLayoutParams(new FrameLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.MATCH_PARENT
        ));

        TextView title = new TextView(this);
        title.setText(R.string.offline_title);
        title.setTextColor(Color.WHITE);
        title.setTextSize(24);
        title.setGravity(Gravity.CENTER);
        title.setPadding(0, 0, 0, 16);

        TextView message = new TextView(this);
        message.setText(R.string.offline_message);
        message.setTextColor(Color.rgb(190, 203, 235));
        message.setTextSize(16);
        message.setGravity(Gravity.CENTER);
        message.setPadding(0, 0, 0, 28);

        Button retry = new Button(this);
        retry.setText(R.string.retry_button);
        retry.setAllCaps(false);
        retry.setOnClickListener(view -> {
            showWebView();
            webView.loadUrl(APP_URL);
        });

        container.addView(title);
        container.addView(message);
        container.addView(retry);

        errorView = container;
        root.addView(errorView);
    }

    private void showWebView() {
        webView.setVisibility(View.VISIBLE);
        errorView.setVisibility(View.GONE);
    }

    private void showErrorView() {
        errorView.setVisibility(View.VISIBLE);
        webView.setVisibility(View.GONE);
    }

    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
            return;
        }

        super.onBackPressed();
    }

    private final class NeverAloneWebViewClient extends WebViewClient {
        @Override
        public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            Uri uri = request.getUrl();
            return handleNavigation(uri);
        }

        @Override
        public boolean shouldOverrideUrlLoading(WebView view, String url) {
            return handleNavigation(Uri.parse(url));
        }

        @Override
        public void onPageStarted(WebView view, String url, Bitmap favicon) {
            super.onPageStarted(view, url, favicon);

            Uri uri = Uri.parse(url);
            if (isLogoutRequest(uri)) {
                logoutInProgress = true;
            }
        }

        @Override
        public void onPageFinished(WebView view, String url) {
            super.onPageFinished(view, url);
            flushCookies();

            if (logoutInProgress && isAllowedHost(Uri.parse(url).getHost())) {
                finishLogout(view);
            }

            showWebView();
        }

        @Override
        public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
            super.onReceivedError(view, request, error);
            if (request.isForMainFrame()) {
                showErrorView();
            }
        }
    }

    private boolean handleNavigation(Uri uri) {
        String scheme = uri.getScheme();
        String host = uri.getHost();

        if (scheme == null) {
            return false;
        }

        if ("https".equalsIgnoreCase(scheme) && isAllowedHost(host)) {
            return false;
        }

        Intent intent = new Intent(Intent.ACTION_VIEW, uri);
        try {
            startActivity(intent);
        } catch (ActivityNotFoundException ignored) {
            // Leave the user in-app if Android has no handler for the external URL.
        }
        return true;
    }

    private boolean isAllowedHost(String host) {
        if (host == null) {
            return false;
        }

        return ALLOWED_HOST.equalsIgnoreCase(host) || ("www." + ALLOWED_HOST).equalsIgnoreCase(host);
    }

    private boolean isLogoutRequest(Uri uri) {
        if (!isAllowedHost(uri.getHost())) {
            return false;
        }

        String path = uri.getPath();
        String action = uri.getQueryParameter("action");

        return WORDPRESS_LOGIN_PATH.equals(path) && "logout".equalsIgnoreCase(action);
    }

    private void finishLogout(WebView view) {
        logoutInProgress = false;
        view.clearHistory();
        view.clearCache(false);

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.removeAllCookies(value -> cookieManager.flush());
    }

    private void flushCookies() {
        CookieManager.getInstance().flush();
    }
}
