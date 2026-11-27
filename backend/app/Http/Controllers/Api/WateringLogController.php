<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plant;
use App\Models\WateringLog;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class WateringLogController extends Controller
{
    private function formatWateringLog(WateringLog $log, Plant $plant): array
    {
        return [
            'id' => $log->id,
            'plant_id' => $log->plant_id,
            'user_id' => $log->user_id,
            'watered_on' => $log->watered_on,
            'amount_ml' => $log->amount_ml,
            'notes' => $log->notes,
            'next_watering_date' => Carbon::parse($log->watered_on)
                ->addDays($plant->watering_interval_days)
                ->toDateString(),
            'created_at' => $log->created_at,
            'updated_at' => $log->updated_at,
        ];
    }

    public function index(Plant $plant)
    {
        $logs = $plant->waterings()
            ->orderByDesc('watered_on')
            ->orderByDesc('id')
            ->get()
            ->map(fn (WateringLog $log) => $this->formatWateringLog($log, $plant))
            ->values();

        return response()->json($logs);
    }

    public function store(Request $request, Plant $plant)
    {
        $today = Carbon::today()->toDateString();

        $validator = Validator::make($request->all(), [
            'watered_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'amount_ml' => ['required', 'integer', 'min:50', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            Log::warning('Watering log validation failed', [
                'who' => [
                    'user_id' => auth()->id() ?? 'guest',
                    'ip' => $request->ip(),
                ],
                'what' => [
                    'action' => 'store_watering_log',
                    'endpoint' => $request->path(),
                ],
                'why' => [
                    'plant_id' => $plant->id,
                    'reason' => 'Validation error',
                    'failed_fields' => array_keys($validator->errors()->toArray()),
                    'errors' => $validator->errors()->toArray(),
                ],
            ]);

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $requestedDate = Carbon::parse($validated['watered_on'])->toDateString();

        // Aturan bisnis domain (AC-2): jeda minimal ceil(watering_interval_days / 2) hari sejak penyiraman terakhir.
        $latestWateredOn = $plant->waterings()->max('watered_on');
        if ($latestWateredOn !== null) {
            $minCooldownDays = (int) ceil($plant->watering_interval_days / 2);
            $earliestAllowedDate = Carbon::parse($latestWateredOn)
                ->addDays($minCooldownDays)
                ->toDateString();

            if ($requestedDate < $earliestAllowedDate) {
                $message = "Tanaman baru dapat disiram kembali paling cepat pada {$earliestAllowedDate} (jeda minimal {$minCooldownDays} hari).";

                Log::warning('Watering log rejected by anti-overwatering business rule', [
                    'who' => [
                        'user_id' => auth()->id() ?? 'guest',
                        'ip' => $request->ip(),
                    ],
                    'what' => [
                        'action' => 'store_watering_log',
                        'endpoint' => $request->path(),
                    ],
                    'why' => [
                        'plant_id' => $plant->id,
                        'reason' => 'Anti-overwatering cooldown violation',
                        'requested_date' => $requestedDate,
                        'last_watered_on' => $latestWateredOn,
                        'earliest_allowed_date' => $earliestAllowedDate,
                    ],
                ]);

                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'watered_on' => [$message],
                    ],
                ], 422);
            }
        }

        try {
            $log = WateringLog::create([
                'plant_id' => $plant->id,
                'user_id' => $request->user()->id,
                'watered_on' => $requestedDate,
                'amount_ml' => (int) $validated['amount_ml'],
                'notes' => $validated['notes'] ?? null,
            ]);

            Log::info('Watering log recorded successfully', [
                'who' => [
                    'user_id' => $request->user()->id,
                    'ip' => $request->ip(),
                ],
                'what' => [
                    'action' => 'store_watering_log',
                    'endpoint' => $request->path(),
                ],
                'why' => [
                    'watering_log_id' => $log->id,
                    'plant_id' => $plant->id,
                    'watered_on' => $log->watered_on,
                    'amount_ml' => $log->amount_ml,
                ],
            ]);

            return response()->json($this->formatWateringLog($log, $plant), 201);
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => [
                    'watered_on' => ['Tanaman sudah memiliki catatan penyiraman pada tanggal tersebut.'],
                ],
            ], 422);
        } catch (\Throwable $e) {
            Log::error('System error: Failed to record watering log', [
                'who' => [
                    'user_id' => auth()->id() ?? 'guest',
                    'ip' => $request->ip(),
                ],
                'what' => [
                    'action' => 'store_watering_log',
                    'endpoint' => $request->path(),
                ],
                'why' => [
                    'plant_id' => $plant->id,
                    'reason' => 'Database exception or transaction failure',
                    'error_message' => $e->getMessage(),
                    'exception' => get_class($e),
                ],
            ]);

            return response()->json(['message' => 'Internal Server Error'], 500);
        }
    }
}
