package com.dylanakmal.antriku

import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import io.flutter.embedding.android.FlutterActivity

class MainActivity : FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        createQueueChannel()
    }

    // Saluran "antrean" dipakai backend (android.notification.channel_id).
    // Prioritas tinggi supaya notifikasi tampil sebagai pop-up.
    private fun createQueueChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return

        val channel = NotificationChannel(
            "antrean",
            "Panggilan antrean",
            NotificationManager.IMPORTANCE_HIGH,
        ).apply {
            description = "Pemberitahuan saat nomor dipanggil atau giliran hampir tiba."
        }

        getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
    }
}