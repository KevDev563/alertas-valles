package kevin.rodriguez.alertas_valles_mobile.worker

import android.content.Context
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import kevin.rodriguez.alertas_valles_mobile.util.NotificationSync

class SyncNotificationsWorker(
    appContext: Context,
    params: WorkerParameters
) : CoroutineWorker(appContext, params) {

    override suspend fun doWork(): Result {
        NotificationSync.checkForUpdates(applicationContext)
        return Result.success()
    }
}
