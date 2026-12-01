@if (isset($order) && $order->canCancel())
    <details style="margin-top: 18px; padding: 16px 20px; border-radius: 12px; border: 1px solid rgba(240, 218, 170, 0.34); background: linear-gradient(135deg, rgba(54, 84, 109, 0.94), rgba(40, 66, 88, 0.96));">
        <summary style="cursor: pointer; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; list-style: none;">
            <div>
                <strong style="display: block; font-size: 14px; color: #faf0d4;">{{ trans('shop::maison.order-cancel.card-title') }}</strong>
                <span style="display: block; font-size: 12.5px; color: #e4edf4; margin-top: 3px;">{{ trans('shop::maison.order-cancel.card-desc') }}</span>
            </div>
            <span style="padding: 7px 14px; border-radius: 8px; border: 1px solid rgba(240, 218, 170, 0.5); background: rgba(240, 218, 170, 0.14); color: #faf0d4; font-size: 12px; font-weight: 600;">
                {{ trans('shop::maison.order-cancel.open-btn') }}
            </span>
        </summary>
        <form method="POST" action="{{ route('shop.maison.orders.cancel_reason', $order->id) }}" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(240, 218, 170, 0.2); display: grid; gap: 12px;">
            @csrf
            <label style="display: grid; gap: 6px; font-size: 12.5px; color: #f8fafc;">
                <span>{{ trans('shop::maison.order-cancel.reason-label') }}</span>
                <select name="reason" required style="padding: 10px 12px; border-radius: 8px;">
                    <option value="{{ trans('shop::maison.order-cancel.reason-1') }}">{{ trans('shop::maison.order-cancel.reason-1') }}</option>
                    <option value="{{ trans('shop::maison.order-cancel.reason-2') }}">{{ trans('shop::maison.order-cancel.reason-2') }}</option>
                    <option value="{{ trans('shop::maison.order-cancel.reason-3') }}">{{ trans('shop::maison.order-cancel.reason-3') }}</option>
                    <option value="{{ trans('shop::maison.order-cancel.reason-4') }}">{{ trans('shop::maison.order-cancel.reason-4') }}</option>
                    <option value="{{ trans('shop::maison.order-cancel.reason-5') }}">{{ trans('shop::maison.order-cancel.reason-5') }}</option>
                </select>
            </label>
            <label style="display: grid; gap: 6px; font-size: 12.5px; color: #f8fafc;">
                <span>{{ trans('shop::maison.order-cancel.note-label') }}</span>
                <textarea name="note" rows="2" placeholder="{{ trans('shop::maison.order-cancel.note-placeholder') }}" style="padding: 10px 12px; border-radius: 8px;"></textarea>
            </label>
            <div>
                <button type="submit" style="padding: 10px 18px; border-radius: 8px; border: 0; background: linear-gradient(135deg, #f1ddb1, #d5b97f); color: #182b3b; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    {{ trans('shop::maison.order-cancel.confirm-btn') }}
                </button>
            </div>
        </form>
    </details>
@endif
