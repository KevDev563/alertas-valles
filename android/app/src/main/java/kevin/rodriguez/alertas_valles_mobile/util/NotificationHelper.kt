package kevin.rodriguez.alertas_valles_mobile.util

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.content.Context
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import kevin.rodriguez.alertas_valles_mobile.R

object NotificationHelper {

    const val CHANNEL_ALERTS = "alerts_channel"
    const val CHANNEL_MESSAGES = "messages_channel"
    const val CHANNEL_CHAT = "chat_channel"

    fun ensureChannels(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val manager = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val channels = listOf(
            NotificationChannel(CHANNEL_ALERTS, "Alertas", NotificationManager.IMPORTANCE_HIGH).apply {
                description = "Notificaciones de nuevas alertas ambientales"
            },
            NotificationChannel(CHANNEL_MESSAGES, "Avisos", NotificationManager.IMPORTANCE_DEFAULT).apply {
                description = "Notificaciones de nuevos avisos"
            },
            NotificationChannel(CHANNEL_CHAT, "Chat IA", NotificationManager.IMPORTANCE_DEFAULT).apply {
                description = "Notificaciones de respuestas del asistente"
            }
        )
        channels.forEach { manager.createNotificationChannel(it) }
    }

    fun canNotify(context: Context): Boolean {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED
        } else {
            NotificationManagerCompat.from(context).areNotificationsEnabled()
        }
    }

    fun show(context: Context, channelId: String, notificationId: Int, title: String, text: String) {
        ensureChannels(context)
        if (!canNotify(context)) return

        val notification = NotificationCompat.Builder(context, channelId)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(text.take(120))
            .setStyle(NotificationCompat.BigTextStyle().bigText(text.take(500)))
            .setPriority(NotificationCompat.PRIORITY_DEFAULT)
            .setAutoCancel(true)
            .build()

        try {
            NotificationManagerCompat.from(context).notify(notificationId, notification)
        } catch (_: SecurityException) {
            // Permiso denegado o notificaciones bloqueadas.
        }
    }
}
