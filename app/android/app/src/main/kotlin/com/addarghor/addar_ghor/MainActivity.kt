package com.addarghor.addar_ghor

import android.content.Context
import android.content.ActivityNotFoundException
import android.content.Intent
import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Bundle
import android.os.CancellationSignal
import android.os.ParcelFileDescriptor
import android.print.PageRange
import android.print.PrintAttributes
import android.print.PrintDocumentAdapter
import android.print.PrintManager
import android.provider.CalendarContract
import android.view.WindowManager
import android.webkit.WebView
import android.webkit.WebViewClient
import com.ryanheise.audioservice.AudioServiceActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : AudioServiceActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        val updates = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "addar/updates")
        val installer = ReleaseInstaller(this, updates)
        updates.setMethodCallHandler { call, result ->
            if (call.method == "releaseInfo") {
                val packageInfo = packageManager.getPackageInfo(packageName, 0)
                @Suppress("DEPRECATION")
                val code = if (android.os.Build.VERSION.SDK_INT >= 28) packageInfo.longVersionCode else packageInfo.versionCode.toLong()
                result.success(mapOf("code" to code, "package" to packageName, "channel" to getString(R.string.release_channel)))
            } else {
                installer.handle(call, result)
            }
        }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "addar/library")
            .setMethodCallHandler { call, result ->
                if (call.method != "secureReader") {
                    result.notImplemented()
                } else {
                    if (call.arguments == true) {
                        window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
                    } else {
                        window.clearFlags(WindowManager.LayoutParams.FLAG_SECURE)
                    }
                    result.success(null)
                }
            }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "addar/community")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "createNotificationChannels" -> {
                        createNotificationChannels(call.arguments as? Map<*, *> ?: emptyMap<String, String>())
                        result.success(null)
                    }
                    "openCalendar" -> {
                        val title = call.argument<String>("title")
                        val start = call.argument<Number>("start")?.toLong()
                        if (title.isNullOrBlank() || start == null) {
                            result.success(false)
                        } else {
                            val intent = Intent(Intent.ACTION_INSERT, CalendarContract.Events.CONTENT_URI)
                                .putExtra(CalendarContract.Events.TITLE, title)
                                .putExtra(CalendarContract.Events.EVENT_LOCATION, call.argument<String>("venue"))
                                .putExtra(CalendarContract.EXTRA_EVENT_BEGIN_TIME, start)
                            try {
                                startActivity(intent)
                                result.success(true)
                            } catch (_: ActivityNotFoundException) {
                                result.success(false)
                            }
                        }
                    }
                    else -> result.notImplemented()
                }
            }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "addar/receipts")
            .setMethodCallHandler { call, result ->
                if (call.method != "printReceipt") {
                    result.notImplemented()
                    return@setMethodCallHandler
                }
                val html = call.argument<String>("html")
                val name = call.argument<String>("name")
                if (html.isNullOrBlank() || html.length > 50000 || name.isNullOrBlank()) {
                    result.error("receipt_invalid", null, null)
                    return@setMethodCallHandler
                }
                printReceipt(html, name, result)
            }
    }

    private fun createNotificationChannels(labels: Map<*, *>) {
        val manager = getSystemService(NotificationManager::class.java)
        for (category in listOf("adda", "announcement", "membership", "payment", "security", "chat", "promos")) {
            val label = labels[category] as? String ?: continue
            manager.createNotificationChannel(
                NotificationChannel("addar_$category", label, NotificationManager.IMPORTANCE_DEFAULT)
            )
        }
    }

    private fun printReceipt(html: String, name: String, result: MethodChannel.Result) {
        val web = WebView(this)
        web.settings.blockNetworkLoads = true
        web.settings.allowFileAccess = false
        web.settings.allowContentAccess = false
        web.webViewClient = object : WebViewClient() {
            private var started = false

            override fun onPageFinished(view: WebView, url: String) {
                if (started) return
                started = true
                try {
                    val manager = getSystemService(Context.PRINT_SERVICE) as PrintManager
                    val delegate = view.createPrintDocumentAdapter(name)
                    val adapter = object : PrintDocumentAdapter() {
                        override fun onStart() = delegate.onStart()

                        override fun onLayout(
                            old: PrintAttributes?,
                            new: PrintAttributes?,
                            signal: CancellationSignal?,
                            callback: LayoutResultCallback?,
                            extras: Bundle?
                        ) = delegate.onLayout(old, new, signal, callback, extras)

                        override fun onWrite(
                            pages: Array<out PageRange>?,
                            destination: ParcelFileDescriptor?,
                            signal: CancellationSignal?,
                            callback: WriteResultCallback?
                        ) = delegate.onWrite(pages, destination, signal, callback)

                        override fun onFinish() {
                            delegate.onFinish()
                            view.destroy()
                        }
                    }
                    manager.print(name, adapter, PrintAttributes.Builder().build())
                    result.success(null)
                } catch (error: RuntimeException) {
                    view.destroy()
                    result.error("receipt_unavailable", null, null)
                }
            }
        }
        web.loadDataWithBaseURL(null, html, "text/html", "UTF-8", null)
    }
}
