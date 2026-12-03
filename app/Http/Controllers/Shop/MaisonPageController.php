<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Render Maison P&H policy/atelier pages and handle customer order cancellation with reason.
 */
class MaisonPageController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderCommentRepository $orderCommentRepository
    ) {}

    /**
     * Display the authenticity guarantee and returns policy page.
     */
    public function authenticity(): View
    {
        return view('shop::pages.authenticity');
    }

    /**
     * Display the fragrance care and storage guide page.
     */
    public function care(): View
    {
        return view('shop::pages.care');
    }

    /**
     * Display the frequently asked questions page.
     */
    public function faq(): View
    {
        return view('shop::pages.faq');
    }

    /**
     * Cancel an eligible customer order directly while storing the customer's stated reason.
     */
    public function cancelOrderWithReason(Request $request, int $id): RedirectResponse
    {
        $customer = auth()->guard('customer')->user();
        $order = $customer ? $this->orderRepository->findOneWhere([
            'customer_id' => $customer->id,
            'id' => $id,
        ]) : null;

        abort_if(! $order, 404);

        if (! $order->canCancel()) {
            session()->flash('error', trans('shop::maison.order-cancel.cannot-cancel'));

            return redirect()->back();
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:240'],
            'note' => ['nullable', 'string', 'max:400'],
        ]);

        $commentText = trans('shop::maison.order-cancel.comment-prefix').' '.$validated['reason'];

        if (! empty($validated['note'])) {
            $commentText .= ' — '.trim((string) $validated['note']);
        }

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => $commentText,
            'customer_notified' => 1,
        ]);

        $canceled = $this->orderRepository->cancel($order);

        if ($canceled) {
            session()->flash('success', trans('shop::maison.order-cancel.success'));
        } else {
            session()->flash('error', trans('shop::maison.order-cancel.cannot-cancel'));
        }

        return redirect()->back();
    }
}
