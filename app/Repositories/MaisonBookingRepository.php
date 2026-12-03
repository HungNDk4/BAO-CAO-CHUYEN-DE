<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MaisonBookingRepository
{
    /** List future sessions with remaining capacity in salon local time. */
    public function available()
    {
        return DB::table('maison_slots as s')->select('s.*')->selectSub(
            DB::table('maison_bookings')->selectRaw('count(*)')->whereColumn('slot_id', 's.id')->where('status', '!=', 'cancelled'), 'occupied'
        )->where('starts_at', '>', now('Asia/Ho_Chi_Minh')->toDateTimeString())->orderBy('starts_at')->get()
            ->filter(fn ($slot) => $slot->occupied < $slot->capacity);
    }

    /** Create a session or update its capacity under the same reservation lock. */
    public function open(array $input): void
    {
        DB::transaction(function () use ($input) {
            $key = ['salon' => $input['salon'], 'starts_at' => $input['starts_at']];
            DB::table('maison_slots')->insertOrIgnore($key + ['capacity' => $input['capacity']]);
            $slot = DB::table('maison_slots')->where($key)->lockForUpdate()->firstOrFail();
            if ($this->occupied($slot->id) > $input['capacity']) {
                throw ValidationException::withMessages(['capacity' => trans('shop::atelier.capacity-low')]);
            }
            DB::table('maison_slots')->where('id', $slot->id)->update(['capacity' => $input['capacity']]);
        }, 3);
    }

    /** Serialize bookings per slot so retries and concurrent requests cannot overbook. */
    public function book(array $data): ?string
    {
        return DB::transaction(function () use ($data) {
            $slot = DB::table('maison_slots')->where('id', $data['slot_id'])->lockForUpdate()->first();
            if (! $slot || $slot->starts_at <= now('Asia/Ho_Chi_Minh')->toDateTimeString()) {
                throw ValidationException::withMessages(['slot_id' => trans('shop::atelier.unavailable')]);
            }
            if (DB::table('maison_bookings')->where('slot_id', $slot->id)->where('phone', $data['phone'])->where('status', '!=', 'cancelled')->exists()) {
                return null;
            }
            if ($this->occupied($slot->id) >= $slot->capacity) {
                throw ValidationException::withMessages(['slot_id' => trans('shop::atelier.unavailable')]);
            }
            $reference = (string) Str::uuid();
            DB::table('maison_bookings')->insert($data + ['reference' => $reference, 'created_at' => now(), 'updated_at' => now()]);

            return $reference;
        }, 3);
    }

    /** List the day's sessions and customer requests for the concierge. */
    public function agenda(string $day)
    {
        $slots = DB::table('maison_slots')->whereDate('starts_at', $day)->orderBy('starts_at')->get();
        $bookings = DB::table('maison_bookings')->whereIn('slot_id', $slots->pluck('id'))->orderBy('created_at')->get()->groupBy('slot_id');

        return $slots->each(fn ($slot) => $slot->bookings = $bookings->get($slot->id, collect()));
    }

    /** Apply only a valid transition from the current booking status. */
    public function transition(int $id, string $status): void
    {
        $from = match ($status) {
            'confirmed' => ['pending'], 'attended' => ['confirmed'], 'cancelled' => ['pending', 'confirmed'],
        };
        if (! DB::table('maison_bookings')->where('id', $id)->whereIn('status', $from)->update(['status' => $status, 'updated_at' => now()])) {
            throw ValidationException::withMessages(['status' => trans('shop::atelier.refresh')]);
        }
    }

    /** Retrieve a booking with both its private reference and matching phone. */
    public function lookup(string $reference, string $phone): object
    {
        return DB::table('maison_bookings as b')->join('maison_slots as s', 's.id', '=', 'b.slot_id')
            ->select('b.*', 's.salon', 's.starts_at')->where('reference', $reference)->where('phone', $phone)->firstOrFail();
    }

    /** Release or move an upcoming booking after checking destination capacity. */
    public function change(string $reference, string $phone, ?int $destination): void
    {
        $booking = $this->lookup($reference, $phone);
        DB::transaction(function () use ($booking, $phone, $destination) {
            $slots = DB::table('maison_slots')->whereIn('id', array_filter([$booking->slot_id, $destination]))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $row = DB::table('maison_bookings')->where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $now = now('Asia/Ho_Chi_Minh')->toDateTimeString();
            if ($row->slot_id != $booking->slot_id || ! in_array($row->status, ['pending', 'confirmed']) || $booking->starts_at <= $now) {
                throw ValidationException::withMessages(['reference' => trans('shop::atelier.refresh')]);
            }
            if ($destination === (int) $row->slot_id) {
                return;
            }
            if ($destination) {
                $slot = $slots->get($destination);
                if (! $slot || $slot->starts_at <= $now || $this->occupied($destination) >= $slot->capacity
                    || DB::table('maison_bookings')->where('slot_id', $destination)->where('phone', $phone)->where('status', '!=', 'cancelled')->exists()) {
                    throw ValidationException::withMessages(['slot_id' => trans('shop::atelier.unavailable')]);
                }
            }
            DB::table('maison_bookings')->where('id', $row->id)->update([
                'slot_id' => $destination ?? $row->slot_id, 'status' => $destination ? 'pending' : 'cancelled', 'updated_at' => now(),
            ]);
        }, 3);
    }

    /** Count seats still held by customers. */
    private function occupied(int $slot): int
    {
        return DB::table('maison_bookings')->where('slot_id', $slot)->where('status', '!=', 'cancelled')->count();
    }
}
