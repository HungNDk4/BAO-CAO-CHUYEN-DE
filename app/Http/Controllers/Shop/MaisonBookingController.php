<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Repositories\MaisonBookingRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaisonBookingController extends Controller
{
    /** Use a single repository for availability and booking updates. */
    public function __construct(protected MaisonBookingRepository $bookings) {}

    /** Display sessions currently accepting customers. */
    public function contact(): View
    {
        return view('shop::pages.contact', ['slots' => $this->bookings->available()]);
    }

    /** Reserve a seat and return its reference only to the original requester. */
    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slot_id' => 'required|integer|min:1', 'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[\d ()\-]+$/'],
            'email' => 'nullable|email|max:160', 'mood' => 'nullable|string|max:500',
        ]);
        $phone = preg_replace('/\D/', '', $data['phone']);
        $data['phone'] = preg_replace('/^(?:0084|84)(?=\d{9}$)/', '0', $phone);
        validator($data, ['phone' => 'digits_between:9,15'])->validate();
        $reference = $this->bookings->book($data);

        return redirect()->route('shop.maison.contact')->with('success', trans('shop::atelier.received').($reference ? ' · '.$reference : ''));
    }

    /** Look up, move or cancel a booking using its reference and phone. */
    public function manage(Request $request)
    {
        $data = $request->validate([
            'reference' => 'required|uuid', 'phone' => 'required|string|max:32',
            'action' => 'required|in:view,move,cancel', 'slot_id' => 'required_if:action,move|nullable|integer|min:1',
        ]);
        $phone = preg_replace('/^(?:0084|84)(?=\d{9}$)/', '0', preg_replace('/\D/', '', $data['phone']));
        if ($data['action'] !== 'view') {
            $this->bookings->change($data['reference'], $phone, $data['action'] === 'move' ? (int) $data['slot_id'] : null);
        }
        $booking = $this->bookings->lookup($data['reference'], $phone);

        return response()->view('shop::pages.contact', ['booking' => $booking, 'slots' => $this->bookings->available()])->header('Cache-Control', 'private, no-store');
    }

    /** Display the admin agenda for the selected local date. */
    public function agenda(Request $request): View
    {
        $data = $request->validate(['day' => 'nullable|date_format:Y-m-d']);
        $day = $data['day'] ?? now('Asia/Ho_Chi_Minh')->toDateString();

        return view('maison.agenda', ['day' => $day, 'slots' => $this->bookings->agenda($day)]);
    }

    /** Open a local salon session with a configurable seat limit. */
    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'day' => 'required|date_format:Y-m-d', 'hour' => 'required|integer|between:9,20',
            'salon' => 'required|in:hcm,hn,online', 'capacity' => 'required|integer|between:1,100',
        ]);
        $start = sprintf('%s %02d:00:00', $data['day'], $data['hour']);
        if ($start <= now('Asia/Ho_Chi_Minh')->toDateTimeString()) {
            throw ValidationException::withMessages(['hour' => trans('shop::atelier.future')]);
        }
        $this->bookings->open(['starts_at' => $start, 'salon' => $data['salon'], 'capacity' => $data['capacity']]);

        return redirect()->route('admin.maison.agenda', ['day' => $data['day']]);
    }

    /** Update the selected customer's booking. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:confirmed,cancelled,attended']);
        $this->bookings->transition($id, $data['status']);

        return back();
    }
}
