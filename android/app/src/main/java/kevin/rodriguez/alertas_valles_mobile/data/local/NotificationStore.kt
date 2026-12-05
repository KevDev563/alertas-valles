package kevin.rodriguez.alertas_valles_mobile.data.local

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.intPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map

private val Context.notificationDataStore by preferencesDataStore(name = "notifications")

class NotificationStore(private val context: Context) {

    private val lastAlertIdKey = intPreferencesKey("last_alert_id")
    private val lastMessageIdKey = intPreferencesKey("last_message_id")

    suspend fun getLastAlertId(): Int = context.notificationDataStore.data.map { it[lastAlertIdKey] ?: 0 }.first()
    suspend fun getLastMessageId(): Int = context.notificationDataStore.data.map { it[lastMessageIdKey] ?: 0 }.first()

    suspend fun setLastAlertId(id: Int) {
        context.notificationDataStore.edit { it[lastAlertIdKey] = id }
    }

    suspend fun setLastMessageId(id: Int) {
        context.notificationDataStore.edit { it[lastMessageIdKey] = id }
    }
}
