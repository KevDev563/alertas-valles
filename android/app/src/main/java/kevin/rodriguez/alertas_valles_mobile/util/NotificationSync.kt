package kevin.rodriguez.alertas_valles_mobile.util

import android.content.Context
import kevin.rodriguez.alertas_valles_mobile.data.api.ApiClient
import kevin.rodriguez.alertas_valles_mobile.data.local.NotificationStore
import kevin.rodriguez.alertas_valles_mobile.data.local.ServerConfigStore
import kevin.rodriguez.alertas_valles_mobile.data.local.TokenStore

object NotificationSync {

    suspend fun checkForUpdates(context: Context) {
        try {
            val serverConfigStore = ServerConfigStore(context)
            val tokenStore = TokenStore(context)
            val notificationStore = NotificationStore(context)

            val baseUrl = serverConfigStore.getBaseUrl()
            val token = tokenStore.getToken()
            val api = ApiClient.create(baseUrl) { token }

            val alerts = api.alerts().data
            val messages = api.messages().data

            val lastAlertId = notificationStore.getLastAlertId()
            val lastMessageId = notificationStore.getLastMessageId()

            val maxAlertId = alerts.maxOfOrNull { it.id } ?: 0
            val maxMessageId = messages.maxOfOrNull { it.id } ?: 0

            if (lastAlertId == 0) {
                notificationStore.setLastAlertId(maxAlertId)
            } else {
                val newAlerts = alerts.filter { it.id > lastAlertId }
                if (newAlerts.isNotEmpty()) {
                    val newest = newAlerts.maxByOrNull { it.id }
                    NotificationHelper.show(
                        context,
                        NotificationHelper.CHANNEL_ALERTS,
                        1001,
                        "Nueva alerta",
                        if (newAlerts.size == 1) {
                            "${newest?.title ?: "Alerta"}: ${newest?.description ?: ""}".trim()
                        } else {
                            "Tienes ${newAlerts.size} alertas nuevas. La más reciente: ${newest?.title ?: ""}"
                        }
                    )
                    notificationStore.setLastAlertId(maxAlertId)
                }
            }

            if (lastMessageId == 0) {
                notificationStore.setLastMessageId(maxMessageId)
            } else {
                val newMessages = messages.filter { it.id > lastMessageId }
                if (newMessages.isNotEmpty()) {
                    val newest = newMessages.maxByOrNull { it.id }
                    NotificationHelper.show(
                        context,
                        NotificationHelper.CHANNEL_MESSAGES,
                        1002,
                        "Nuevo aviso",
                        if (newMessages.size == 1) {
                            "${newest?.title ?: "Aviso"}: ${newest?.body ?: ""}".trim()
                        } else {
                            "Tienes ${newMessages.size} avisos nuevos. El más reciente: ${newest?.title ?: ""}"
                        }
                    )
                    notificationStore.setLastMessageId(maxMessageId)
                }
            }
        } catch (_: Exception) {
            // Silencioso: se reintentará en el siguiente ciclo.
        }
    }
}
