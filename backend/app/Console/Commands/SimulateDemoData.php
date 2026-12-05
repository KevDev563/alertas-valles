<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Message;
use App\Models\SensorReading;
use App\Models\Zone;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:simulate {--loop : Ejecutar continuamente} {--minutes=15 : Minutos entre cada ciclo cuando se usa --loop}')]
#[Description('Genera lecturas, alertas y avisos de demo para mantener el MVP vivo durante la presentación')]
class SimulateDemoData extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $loop = (bool) $this->option('loop');
        $minutes = max(1, (int) $this->option('minutes'));

        do {
            $this->runCycle();
            if ($loop) {
                $this->info("Esperando {$minutes} minutos para el siguiente ciclo... (Ctrl+C para detener)");
                sleep($minutes * 60);
            }
        } while ($loop);

        return self::SUCCESS;
    }

    private function runCycle(): void
    {
        $now = now();
        $zone = Zone::query()->where('slug', 'region-valles')->first();

        $readingsCount = $this->generateReadings($now);
        $alert = $this->generateAlert($zone?->id, $now);
        $message = $this->generateMessage($zone?->id, $now);

        $this->info("[{$now->toDateTimeString()}] Lecturas: {$readingsCount} | Alerta: {$alert->title} ({$alert->level}) | Aviso: {$message->title}");
    }

    private function generateReadings(\Illuminate\Support\Carbon $now): int
    {
        $estacion = 'Estacion_02';
        $sensorNames = SensorReading::query()
            ->where('estacion', $estacion)
            ->select('sensor_name')
            ->distinct()
            ->pluck('sensor_name')
            ->all();

        if (empty($sensorNames)) {
            $sensorNames = [
                'Presion', 'Altitud', 'Humedad', 'Temperatura', 'Luz',
                'Particulas 1um', 'Particulas 2.5um', 'Particula 10um',
                'Lluvia', 'Anenometro', 'CO2', 'Radiacion UV', 'Direccion del Viento', 'Temp_CPU',
            ];
        }

        $defaults = [
            'Presion' => [880.0, 0.8],
            'Altitud' => [1171.0, 1.5],
            'Humedad' => [45.0, 5.0],
            'Temperatura' => [24.0, 2.5],
            'Luz' => [50.0, 15.0],
            'Particulas 1um' => [12.0, 4.0],
            'Particulas 2.5um' => [18.0, 5.0],
            'Particula 10um' => [20.0, 6.0],
            'Lluvia' => [0.0, 0.2],
            'Anenometro' => [2.0, 1.5],
            'CO2' => [400.0, 10.0],
            'Radiacion UV' => [3.0, 2.0],
            'Temp_CPU' => [45.0, 3.0],
        ];
        $windDirections = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'O', 'NO'];

        $rows = [];
        foreach ($sensorNames as $sensorName) {
            $last = SensorReading::query()
                ->where('estacion', $estacion)
                ->where('sensor_name', $sensorName)
                ->orderByDesc('fecha')
                ->first();

            $value = $this->nextValue($sensorName, $last?->sensor_dato, $defaults, $windDirections);

            $rows[] = [
                'estacion' => $estacion,
                'sensor_name' => $sensorName,
                'sensor_dato' => (string) $value,
                'fecha' => $now->toDateTimeString(),
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        SensorReading::query()->insert($rows);

        return count($rows);
    }

    private function nextValue(string $sensorName, ?string $lastValue, array $defaults, array $windDirections): string|float|int
    {
        if ($sensorName === 'Direccion del Viento' || $sensorName === 'Direccion del viento') {
            return $windDirections[array_rand($windDirections)];
        }

        [$base, $variation] = $defaults[$sensorName] ?? [20.0, 2.0];
        $numeric = is_numeric($lastValue) ? (float) $lastValue : $base;
        if ($numeric < 0) {
            $numeric = $base;
        }

        $delta = (mt_rand(-100, 100) / 100) * $variation;
        $next = $numeric + $delta;

        if (in_array($sensorName, ['Lluvia', 'Anenometro', 'Radiacion UV', 'Luz'], true)) {
            $next = max(0, $next);
        }
        if (in_array($sensorName, ['Humedad'], true)) {
            $next = max(0, min(100, $next));
        }

        return round($next, 2);
    }

    private function generateAlert(?int $zoneId, \Illuminate\Support\Carbon $now): Alert
    {
        $catalog = [
            ['title' => 'Calor moderado', 'description' => 'Temperatura en aumento. Mantente hidratado y evita exposición prolongada al sol.', 'level' => 'warning'],
            ['title' => 'Ráfagas de viento', 'description' => 'Se detectan variaciones de viento. Asegura objetos sueltos en exteriores.', 'level' => 'warning'],
            ['title' => 'Condiciones estables', 'description' => 'Los sensores reportan condiciones dentro de rangos normales en la zona.', 'level' => 'info'],
            ['title' => 'Calidad del aire a vigilar', 'description' => 'Se observan partículas elevadas. Considera limitar actividad física intensa al aire libre.', 'level' => 'warning'],
            ['title' => 'Posible lluvia ligera', 'description' => 'Cambios en humedad y presión sugieren posibilidad de lluvia ligera. Lleva precauciones.', 'level' => 'info'],
        ];

        $pick = $catalog[array_rand($catalog)];

        return Alert::query()->create([
            'zone_id' => $zoneId,
            'title' => $pick['title'],
            'description' => $pick['description'],
            'level' => $pick['level'],
            'source' => 'system',
            'active' => true,
            'starts_at' => $now,
        ]);
    }

    private function generateMessage(?int $zoneId, \Illuminate\Support\Carbon $now): Message
    {
        $catalog = [
            ['title' => 'Recomendación del día', 'body' => 'Mantente informado por los canales oficiales y revisa las alertas activas en la app.'],
            ['title' => 'Recordatorio de prevención', 'body' => 'Prepara un kit básico de emergencia y ubica rutas seguras en tu localidad.'],
            ['title' => 'Actualización de monitoreo', 'body' => 'Se han actualizado las lecturas de la estación de la Región Valles. Consulta la sección de lecturas.'],
            ['title' => 'Aviso a la comunidad', 'body' => 'Ante cualquier cambio brusco en el clima, sigue las indicaciones de protección civil.'],
        ];

        $pick = $catalog[array_rand($catalog)];

        return Message::query()->create([
            'zone_id' => $zoneId,
            'title' => $pick['title'],
            'body' => $pick['body'],
            'source' => 'system',
            'published_at' => $now,
        ]);
    }
}
