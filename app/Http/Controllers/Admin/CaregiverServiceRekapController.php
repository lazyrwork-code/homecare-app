<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaregiverServicePrice;
use App\Models\Service;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverServiceRekapController extends Controller
{
    use ApiResponse;

    // ──────────────────────────────────────────────────────
    // REKAP CAREGIVER
    // ──────────────────────────────────────────────────────

    /**
     * GET /admin/layanan/rekap-caregiver
     * List semua caregiver beserta summary layanan mereka.
     */
    public function rekapCaregiver(Request $request): JsonResponse
    {
        try {
            $caregivers = User::caregiver()
                ->with([
                    'caregiverProfile:user_id,profession',
                    'services' => fn($q) => $q->where('services.is_active', true)
                        ->withPivot('is_active', 'custom_price'),
                ])
                ->get()
                ->map(function ($user) {
                    $services       = $user->services;
                    $totalLayanan   = $services->count();
                    $aktif          = $services->where('pivot.is_active', true)->count();
                    $nonaktif       = $services->where('pivot.is_active', false)->count();

                    return [
                        'id'            => $user->id,
                        'name'          => $user->name,
                        'profession'    => $user->caregiverProfile?->profession ?? '—',
                        'total_layanan' => $totalLayanan,
                        'aktif'         => $aktif,
                        'nonaktif'      => $nonaktif,
                    ];
                });

            return $this->success('Rekap caregiver berhasil diambil.', $caregivers);

        } catch (\Throwable $e) {
            \Log::error('rekapCaregiver error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['debug' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()], 500);
        }
    }

    /**
     * GET /admin/layanan/rekap-caregiver/{id}
     * Detail layanan milik satu caregiver.
     */
    public function rekapCaregiverDetail(Request $request, int $id): JsonResponse
    {
        $caregiver = User::with([
            'caregiverProfile:user_id,profession',
            'services' => fn($q) => $q->where('services.is_active', true)
                ->withPivot('is_active', 'custom_price')
                ->with([
                    'serviceOptions' => fn($q) => $q->where('is_active', true), 
                ]),
        ])->findOrFail($id);

        $services = $caregiver->services->map(function ($service) use ($caregiver) {
            $pivot = $service->pivot;

            $data = [
                'id'           => $service->id,
                'name'         => $service->name,
                'type'         => $service->type,
                'duration'     => $service->duration,
                'duration_unit'=> $service->duration_unit,
                'base_price'   => $service->base_price,
                'price_unit'   => $service->price_unit,
                'custom_price' => $pivot->custom_price ?? $service->base_price,
                'is_active'    => (bool) $pivot->is_active,
            ];

            // Untuk Layanan Paket — sertakan options + harga caregiver
            if ($service->type === 'Layanan Paket') {
                $options = $service->serviceOptions->map(function ($option) use ($caregiver) {
                    $price = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
                        ->where('service_option_id', $option->id)
                        ->first();

                    return [
                        'id'            => $option->id,
                        'option_name'   => $option->option_name,
                        'duration'      => $option->duration,
                        'duration_unit' => $option->duration_unit,
                        'base_price'    => $option->base_price,
                        'price_unit'    => $option->price_unit,
                        'custom_price'  => $price?->custom_price ?? $option->base_price,
                        'is_active'     => $price ? (bool) $price->is_active : true,
                    ];
                })->values();

                $totalPaketAktif = $options->filter(fn($o) => $o['is_active'])->count();

                $data['options']              = $options;
                $data['total_paket']          = $options->count();
                $data['total_paket_aktif']    = $totalPaketAktif;
                $data['total_paket_nonaktif'] = $options->count() - $totalPaketAktif;

                unset($data['base_price'], $data['custom_price']);
            }

            return $data;
        });

        return $this->success('Detail rekap caregiver berhasil diambil.', [
            'caregiver' => [
                'id'         => $caregiver->id,
                'name'       => $caregiver->name,
                'profession' => $caregiver->caregiverProfile?->profession ?? '—',
            ],
            'services' => $services,
        ]);
    }

    /**
     * PUT /admin/layanan/rekap-caregiver/{id}/{serviceId}
     * Update tarif + status layanan caregiver dari sisi admin.
     */
    public function updateCaregiverService(Request $request, int $id, int $serviceId): JsonResponse
    {
        $caregiver = User::findOrFail($id);
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);

        // Pastikan caregiver memiliki layanan ini
        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->first();

        if (!$pivot) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        $request->validate([
            'is_active'    => ['required', 'boolean'],
            'custom_price' => ['required_if:type,Layanan Langsung', 'nullable', 'numeric', 'min:0'],
            'options'      => ['required_if:type,Layanan Paket', 'nullable', 'array'],
            'options.*.id'           => ['required_with:options', 'exists:service_options,id'],
            'options.*.custom_price' => ['required_with:options', 'numeric', 'min:0'],
            'options.*.is_active'    => ['required_with:options', 'boolean'],
        ]);

        // Validasi harga Layanan Langsung
        if ($service->type === 'Layanan Langsung' && $request->custom_price !== null) {
            if ($request->custom_price < $service->base_price) {
                return $this->error(
                    'Tarif tidak boleh lebih rendah dari harga standar yang ditentukan.',
                    422
                );
            }
        }

        // Validasi harga Layanan Paket
        if ($service->type === 'Layanan Paket' && $request->options) {
            foreach ($request->options as $optionData) {
                $option = $service->serviceOptions->find($optionData['id']);
                if ($option && $optionData['custom_price'] < $option->base_price) {
                    return $this->error(
                        "Tarif paket \"{$option->option_name}\" tidak boleh lebih rendah dari harga standar.",
                        422
                    );
                }
            }
        }

        // Update pivot caregiver_services
        $pivotData = ['is_active' => $request->is_active];
        if ($service->type === 'Layanan Langsung' && $request->custom_price !== null) {
            $pivotData['custom_price'] = $request->custom_price;
        }
        $caregiver->services()->updateExistingPivot($serviceId, $pivotData);

        // Update harga per option (Layanan Paket)
        if ($service->type === 'Layanan Paket' && $request->options) {
            foreach ($request->options as $optionData) {
                CaregiverServicePrice::updateOrCreate(
                    [
                        'caregiver_id'      => $caregiver->id,
                        'service_option_id' => $optionData['id'],
                    ],
                    [
                        'custom_price' => $optionData['custom_price'],
                    ]
                );

                $service->serviceOptions()
                    ->where('id', $optionData['id'])
                    ->update(['is_active' => $optionData['is_active']]);
            }
        }

        return $this->success('Layanan caregiver berhasil diperbarui.');
    }

    // ──────────────────────────────────────────────────────
    // REKAP LAYANAN
    // ──────────────────────────────────────────────────────

    /**
     * GET /admin/layanan/rekap-layanan
     * List semua layanan beserta summary caregiver.
     */
    public function rekapLayanan(Request $request): JsonResponse
    {
        $services = Service::where('is_active', true)
            ->with([
                'caregivers' => fn($q) => $q->withPivot('is_active', 'custom_price'),
                'serviceOptions',
            ])
            ->orderBy('order')
            ->get()
            ->map(function ($service) {
                $caregivers   = $service->caregivers;
                $totalCaregiver = $caregivers->count();
                $aktif          = $caregivers->where('pivot.is_active', true)->count();
                $nonaktif       = $caregivers->where('pivot.is_active', false)->count();

                return [
                    'id'              => $service->id,
                    'name'            => $service->name,
                    'type'            => $service->type,
                    'total_caregiver' => $totalCaregiver,
                    'aktif'           => $aktif,
                    'nonaktif'        => $nonaktif,
                ];
            });

        return $this->success('Rekap layanan berhasil diambil.', $services);
    }

    /**
     * GET /admin/layanan/rekap-layanan/{id}
     * Detail caregiver yang memiliki layanan ini.
     */
    public function rekapLayananDetail(Request $request, int $id): JsonResponse
    {
        $service = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true), 
            'caregivers' => fn($q) => $q
                ->withPivot('is_active', 'custom_price')
                ->with('caregiverProfile:user_id,profession'),
        ])->findOrFail($id);

        $caregivers = $service->caregivers->map(function ($caregiver) use ($service) {
            $pivot = $caregiver->pivot;

            $data = [
                'id'         => $caregiver->id,
                'name'       => $caregiver->name,
                'profession' => $caregiver->caregiverProfile?->profession ?? '—',
                'is_active'  => (bool) $pivot->is_active,
            ];

            if ($service->type === 'Layanan Langsung') {
                $data['custom_price'] = $pivot->custom_price ?? $service->base_price;
                $data['price_unit']   = $service->price_unit;
            }

            if ($service->type === 'Layanan Paket') {
                $totalPaket = $service->serviceOptions->count(); // sudah hanya master aktif

                $totalPaketAktif = $service->serviceOptions->filter(function ($option) use ($caregiver) {
                    $price = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
                        ->where('service_option_id', $option->id)
                        ->first();
                    return $price ? (bool) $price->is_active : true; // fallback aktif
                })->count();

                $totalPaketNonaktif = $totalPaket - $totalPaketAktif;

                $data['total_paket']          = $totalPaket;
                $data['total_paket_aktif']    = $totalPaketAktif;
                $data['total_paket_nonaktif'] = $totalPaketNonaktif;
            }

            return $data;
        });

        $meta = [
            'id'           => $service->id,
            'name'         => $service->name,
            'type'         => $service->type,
            'duration'     => $service->duration,
            'duration_unit'=> $service->duration_unit,
            'total_paket'  => $service->serviceOptions->count(),
        ];

        return $this->success('Detail rekap layanan berhasil diambil.', [
            'service'    => $meta,
            'caregivers' => $caregivers,
        ]);
    }

    /**
     * GET /admin/layanan/rekap-layanan/{serviceId}/caregiver/{caregiverId}
     * Detail paket per caregiver (untuk Layanan Paket).
     */
    public function rekapLayananDetailPaket(Request $request, int $serviceId, int $caregiverId): JsonResponse
    {
        $service = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true), 
        ])->findOrFail($serviceId);
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);

        $options = $service->serviceOptions->map(function ($option) use ($caregiverId) {
            $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
                ->where('service_option_id', $option->id)
                ->first();

            return [
                'id'            => $option->id,
                'option_name'   => $option->option_name,
                'duration'      => $option->duration,
                'duration_unit' => $option->duration_unit,
                'base_price'    => $option->base_price,
                'price_unit'    => $option->price_unit,
                'custom_price'  => $price?->custom_price ?? $option->base_price,
                'is_active'     => $price ? (bool) $price->is_active : true,
            ];
        });

        return $this->success('Detail paket caregiver berhasil diambil.', [
            'service'   => [
                'id'   => $service->id,
                'name' => $service->name,
                'type' => $service->type,
            ],
            'caregiver' => [
                'id'         => $caregiver->id,
                'name'       => $caregiver->name,
                'profession' => $caregiver->caregiverProfile?->profession ?? '—',
            ],
            'options' => $options,
        ]);
    }

    /**
     * GET /admin/layanan/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit
     */
    public function rekapLayananCaregiverEdit(int $serviceId, int $caregiverId): JsonResponse
    {
        $service = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true), // tambah filter master
        ])->findOrFail($serviceId);
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);

        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->withPivot('is_active', 'custom_price', 'updated_at')
            ->first();

        if (!$pivot) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        $data = [
            'id'                   => $service->id,
            'name'                 => $service->name,
            'type'                 => $service->type,
            'duration'             => $service->duration,
            'duration_unit'        => $service->duration_unit,
            'standard_price'       => $service->base_price,
            'price_unit'           => $service->price_unit,
            'custom_price'         => $pivot->pivot->custom_price ?? $service->base_price,
            'is_active'            => (bool) $pivot->pivot->is_active,
            'caregiver_name'       => $caregiver->name,
            'caregiver_profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'updated_at'           => $pivot->pivot->updated_at
                                        ? \Carbon\Carbon::parse($pivot->pivot->updated_at)->format('d M Y, H:i')
                                        : '—',
        ];

        if ($service->type === 'Layanan Paket') {
            $options = $service->serviceOptions->map(function ($option) use ($caregiverId) {
                $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
                    ->where('service_option_id', $option->id)
                    ->first();
                return [
                    'id'           => $option->id,
                    'option_name'  => $option->option_name,
                    'base_price'   => $option->base_price,
                    'price_unit'   => $option->price_unit,
                    'custom_price' => $price?->custom_price ?? $option->base_price,
                    'is_active'    => $price ? (bool) $price->is_active : true, // fix fallback
                ];
            });

            $data['options']           = $options;
            $data['total_paket']       = $options->count();
            $data['total_paket_aktif'] = $options->filter(fn($o) => $o['is_active'])->count();

            unset($data['standard_price'], $data['custom_price']);
        }

        return $this->success('Data edit layanan caregiver berhasil diambil.', $data);
    }

    /**
     * PUT /admin/layanan/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit
     */
    public function updateLayananCaregiver(Request $request, int $serviceId, int $caregiverId): JsonResponse
    {
        return $this->updateCaregiverService($request, $caregiverId, $serviceId);
    }

    /**
     * GET /admin/layanan/rekap-caregiver/{id}/{serviceId}
     */
    public function rekapCaregiverServiceEdit(int $id, int $serviceId): JsonResponse
    {
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($id);
        $service = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true), // tambah filter master
        ])->findOrFail($serviceId);

        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->withPivot('is_active', 'custom_price', 'updated_at')
            ->first();

        if (!$pivot) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        $data = [
            'id'                   => $service->id,
            'name'                 => $service->name,
            'type'                 => $service->type,
            'duration'             => $service->duration,
            'duration_unit'        => $service->duration_unit,
            'standard_price'       => $service->base_price,
            'price_unit'           => $service->price_unit,
            'custom_price'         => $pivot->pivot->custom_price ?? $service->base_price,
            'is_active'            => (bool) $pivot->pivot->is_active,
            'caregiver_name'       => $caregiver->name,
            'caregiver_profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'updated_at'           => $pivot->pivot->updated_at
                                        ? \Carbon\Carbon::parse($pivot->pivot->updated_at)->format('d M Y, H:i')
                                        : '—',
        ];

        if ($service->type === 'Layanan Paket') {
            $options = $service->serviceOptions->map(function ($option) use ($id) {
                $price = CaregiverServicePrice::where('caregiver_id', $id)
                    ->where('service_option_id', $option->id)
                    ->first();
                return [
                    'id'           => $option->id,
                    'option_name'  => $option->option_name,
                    'base_price'   => $option->base_price,
                    'price_unit'   => $option->price_unit,
                    'custom_price' => $price?->custom_price ?? $option->base_price,
                    'is_active'    => $price ? (bool) $price->is_active : true, // fix fallback
                ];
            });

            $data['options']           = $options;
            $data['total_paket']       = $options->count();
            $data['total_paket_aktif'] = $options->filter(fn($o) => $o['is_active'])->count();

            unset($data['standard_price'], $data['custom_price']);
        }

        return $this->success('Data edit layanan caregiver berhasil diambil.', $data);
    }

    /**
     * GET /admin/layanan/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit/{optionId}
     */
    public function rekapLayananOptionEdit(int $serviceId, int $caregiverId, int $optionId): JsonResponse
    {
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);
        $option = $service->serviceOptions()->where('is_active', true)->findOrFail($optionId);

        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->withPivot('is_active', 'updated_at')
            ->first();

        if (!$pivot) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
            ->where('service_option_id', $optionId)
            ->first();

        return $this->success('Data edit option berhasil diambil.', [
            'id'                   => $service->id,
            'name'                 => $service->name,
            'type'                 => $service->type,
            'duration'             => $option->duration,
            'duration_unit'        => $option->duration_unit,
            'standard_price'       => $option->base_price,
            'price_unit'           => $option->price_unit,
            'custom_price'         => $price?->custom_price ?? $option->base_price,
            'is_active'            => $price ? (bool) $price->is_active : true,
            'caregiver_name'       => $caregiver->name,
            'caregiver_profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'updated_at'           => $pivot->pivot->updated_at
                                        ? \Carbon\Carbon::parse($pivot->pivot->updated_at)->format('d M Y, H:i')
                                        : '—',
        ]);
    }

    /**
     * PUT /admin/layanan/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit/{optionId}
     */
    public function updateLayananOption(Request $request, int $serviceId, int $caregiverId, int $optionId): JsonResponse
    {
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);
        $caregiver = User::findOrFail($caregiverId);
        $option    = $service->serviceOptions()->findOrFail($optionId);

        $request->validate([
            'custom_price' => ['required', 'numeric', 'min:0'],
            'is_active'    => ['required', 'boolean'],
        ]);

        if ($request->custom_price < $option->base_price) {
            return $this->error(
                "Tarif tidak boleh lebih rendah dari harga standar ({$option->option_name}).",
                422
            );
        }

        // Update option ini
        CaregiverServicePrice::updateOrCreate(
            [
                'caregiver_id'      => $caregiverId,
                'service_option_id' => $optionId,
            ],
            [
                'custom_price' => $request->custom_price,
                'is_active'    => $request->is_active,
            ]
        );

        // ── Auto-nonaktif pivot ──────────────────────────────
        // Ambil semua option_id milik service ini
        $allOptionIds = $service->serviceOptions->pluck('id');

        // Hitung berapa option yang aktif untuk caregiver ini
        $aktifCount = CaregiverServicePrice::where('caregiver_id', $caregiverId)
            ->whereIn('service_option_id', $allOptionIds)
            ->where('is_active', true)
            ->count();

        // Option yang belum punya record di caregiver_service_prices
        // dianggap aktif (fallback ke master), jadi hitung juga
        $sudahAdaIds = CaregiverServicePrice::where('caregiver_id', $caregiverId)
            ->whereIn('service_option_id', $allOptionIds)
            ->pluck('service_option_id');

        $belumAdaCount = $allOptionIds->diff($sudahAdaIds)->count();

        // Pivot nonaktif hanya kalau 0 option aktif (yang sudah ada record)
        // DAN tidak ada option yang belum ada record (fallback = aktif)
        $pivotIsActive = ($aktifCount + $belumAdaCount) > 0;

        $caregiver->services()->updateExistingPivot($serviceId, [
            'is_active' => $pivotIsActive,
        ]);
        // ────────────────────────────────────────────────────

        return $this->success('Tarif paket berhasil diperbarui.');
    }
}