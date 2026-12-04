package com.addarghor.addar_ghor

import android.content.Intent
import android.content.pm.PackageInfo
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.content.FileProvider
import io.flutter.plugin.common.MethodCall
import io.flutter.plugin.common.MethodChannel
import java.io.File
import java.net.URL
import java.security.MessageDigest
import java.util.concurrent.atomic.AtomicBoolean
import javax.net.ssl.HttpsURLConnection

internal class ReleaseInstaller(private val activity: MainActivity, private val channel: MethodChannel) {
    private val busy = AtomicBoolean(false)

    fun handle(call: MethodCall, result: MethodChannel.Result) {
        if (call.method != "installDirect") {
            result.notImplemented()
            return
        }
        val address = call.argument<String>("url")
        val checksum = call.argument<String>("sha256")
        val version = call.argument<Number>("code")?.toLong()
        if (address == null || checksum == null || !checksum.matches(Regex("[a-f0-9]{64}")) || version == null) {
            result.error("invalid_update", null, null)
            return
        }
        if (!activity.packageManager.canRequestPackageInstalls()) {
            try {
                activity.startActivity(Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:${activity.packageName}")))
                result.success(false)
            } catch (_: Exception) {
                result.error("permission_unavailable", null, null)
            }
            return
        }
        if (!busy.compareAndSet(false, true)) {
            result.error("busy", null, null)
            return
        }
        Thread {
            val directory = File(activity.cacheDir, "verified-updates")
            val temp = File(directory, "candidate-partial.apk")
            val apk = File(directory, "candidate.apk")
            try {
                if (!directory.isDirectory && !directory.mkdirs()) error("Storage")
                val url = URL(address)
                if (url.protocol != "https" || url.userInfo != null || !url.path.startsWith("/api/v1/updates/files/")) error("URL")
                fetch(url, temp, checksum)
                verify(temp, version)
                if (apk.exists() && !apk.delete()) error("Storage")
                if (!temp.renameTo(apk)) error("Storage")
                activity.runOnUiThread {
                    try {
                        val uri = FileProvider.getUriForFile(activity, "${activity.packageName}.updates", apk)
                        activity.startActivity(Intent(Intent.ACTION_VIEW).setDataAndType(uri, "application/vnd.android.package-archive")
                            .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION))
                        result.success(true)
                    } catch (_: Exception) {
                        apk.delete()
                        result.error("installer_unavailable", null, null)
                    }
                }
            } catch (_: Exception) {
                temp.delete()
                activity.runOnUiThread { result.error("verification_failed", null, null) }
            } finally {
                busy.set(false)
            }
        }.start()
    }

    private fun fetch(url: URL, file: File, checksum: String) {
        val connection = url.openConnection() as HttpsURLConnection
        connection.instanceFollowRedirects = false
        connection.connectTimeout = 12000
        connection.readTimeout = 20000
        connection.setRequestProperty("Accept-Encoding", "identity")
        val digest = MessageDigest.getInstance("SHA-256")
        val maximum = 200L * 1024 * 1024
        try {
            if (connection.responseCode != 200) error("Download")
            val expected = connection.contentLengthLong
            if (expected > maximum) error("Size")
            var total = 0L
            var progress = -1
            connection.inputStream.use { input ->
                file.outputStream().use { output ->
                    val buffer = ByteArray(65536)
                    while (true) {
                        val count = input.read(buffer)
                        if (count < 0) break
                        total += count
                        if (total > maximum) error("Size")
                        digest.update(buffer, 0, count)
                        output.write(buffer, 0, count)
                        if (expected > 0) {
                            val next = (total * 100 / expected).coerceAtMost(100).toInt()
                            if (next != progress) {
                                progress = next
                                activity.runOnUiThread { channel.invokeMethod("progress", next) }
                            }
                        }
                    }
                }
            }
            if (expected >= 0 && total != expected) error("Size")
            if (digest.digest().joinToString("") { "%02x".format(it.toInt() and 255) } != checksum) error("Hash")
        } finally {
            connection.disconnect()
        }
    }

    @Suppress("DEPRECATION")
    private fun verify(file: File, target: Long) {
        val pm = activity.packageManager
        val flags = if (Build.VERSION.SDK_INT >= 28) PackageManager.GET_SIGNING_CERTIFICATES else PackageManager.GET_SIGNATURES
        val installed = pm.getPackageInfo(activity.packageName, flags)
        val archive = pm.getPackageArchiveInfo(file.absolutePath, flags) ?: error("Archive")
        fun code(info: PackageInfo): Long = if (Build.VERSION.SDK_INT >= 28) info.longVersionCode else info.versionCode.toLong()
        fun signers(info: PackageInfo): Set<String> {
            val values = if (Build.VERSION.SDK_INT >= 28) info.signingInfo?.apkContentsSigners else info.signatures
            return values?.map { it.toCharsString() }?.toSet().orEmpty()
        }
        val expected = signers(installed)
        if (archive.packageName != activity.packageName || code(archive) != target || target <= code(installed)
            || expected.isEmpty() || signers(archive) != expected) error("Signature")
    }
}
