package kevin.rodriguez.alertas_valles_mobile.util

import java.time.Instant
import java.time.LocalDateTime
import java.time.OffsetDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.time.format.DateTimeParseException

object DateUtils {
    private val outputFormatter: DateTimeFormatter = DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm:ss")

    fun formatDateTime(value: String?): String {
        if (value.isNullOrBlank()) return "-"
        val raw = value.trim()

        // Intentar ISO con offset/Z (ej. 2026-11-23T04:33:50.000000Z)
        try {
            val odt = OffsetDateTime.parse(raw)
            return odt.atZoneSameInstant(ZoneId.systemDefault()).format(outputFormatter)
        } catch (_: DateTimeParseException) {
        }

        try {
            val instant = Instant.parse(raw)
            return instant.atZone(ZoneId.systemDefault()).format(outputFormatter)
        } catch (_: DateTimeParseException) {
        }

        // Intentar formato local tipo "2026-11-23 04:33:50"
        try {
            val ldt = LocalDateTime.parse(raw.replace(' ', 'T'))
            return ldt.atZone(ZoneId.systemDefault()).format(outputFormatter)
        } catch (_: DateTimeParseException) {
        }

        return raw
    }
}
