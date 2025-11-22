<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'student' => [
                'identificationNumber' => $this->student->identification_number,
                'name' => $this->student->name,
                'phoneNumber' => $this->student->phone_number,
                'programStudy' => $this->student->programStudy->name,
                'schoolClass' => $this->student->schoolClass->name,
            ],
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    $commodity = $item->commodity;
                    return [
                        'commodity' => [
                            'id' => $commodity?->id ?? null,
                            'name' => $commodity?->name ?? '-',
                        ],
                        'quantity' => $item->quantity ?? 1,
                    ];
                })->values();
            }, function () {
                // fallback for single-commodity borrowings
                $commodity = $this->commodity ?? null;
                return [
                    [
                        'commodity' => [
                            'id' => $commodity?->id ?? null,
                            'name' => $commodity?->name ?? '-',
                        ],
                        'quantity' => $this->quantity ?? 1,
                    ],
                ];
            }),
            'date' => $this->getDateFormatted(),
            'timeStart' => $this->time_start,
            'timeEnd' => $this->time_end ?? '-',
            'isReturned' => $this->time_end !== null ? 'Sudah dikembalikan.' : 'Belum dikembalikan!',
            'note' => $this->note ?? '-',
        ];
    }
}
