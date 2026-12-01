@auth('customer')
    @php
        $navCustomer = auth()->guard('customer')->user();
        $groupCode = $navCustomer?->group?->code ?? 'general';
        $navTierName = match ($groupCode) {
            'silver' => trans('shop::maison.account.tier-silver'),
            'gold' => trans('shop::maison.account.tier-gold'),
            'platinum' => trans('shop::maison.account.tier-platinum'),
            default => trans('shop::maison.account.tier-member'),
        };
    @endphp
    <div class="account-menu">
        <a class="action-account" href="{{ route('shop.customers.account.profile.index') }}" aria-label="{{ trans('shop::maison.account.profile-aria') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 20c1.6-3.6 4.8-5.5 8-5.5s6.4 1.9 8 5.5" />
            </svg>
            <span class="account-name">{{ $navCustomer->first_name }}</span>
        </a>
        <div class="account-dropdown" role="menu">
            <div class="account-dropdown-head">
                <strong>{{ $navCustomer->first_name }} {{ $navCustomer->last_name }}</strong>
                <span>{{ $navTierName }}</span>
            </div>
            <a href="{{ route('shop.customers.account.profile.index') }}">{{ trans('shop::maison.account.profile-and-tier') }}</a>
            <a href="{{ route('shop.customers.account.orders.index') }}">{{ trans('shop::maison.account.my-orders') }}</a>
            <a href="{{ route('shop.customers.account.addresses.index') }}">{{ trans('shop::maison.account.address-book') }}</a>
            <form method="POST" action="{{ route('shop.customer.session.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="account-logout-btn">{{ trans('shop::maison.account.sign-out') }}</button>
            </form>
        </div>
    </div>
@else
    <a class="action-account" href="{{ route('shop.customer.session.index') }}" aria-label="{{ trans('shop::maison.account.sign-in-aria') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c1.6-3.6 4.8-5.5 8-5.5s6.4 1.9 8 5.5" />
        </svg>
        <span class="account-name">{{ trans('shop::maison.account.label') }}</span>
    </a>
@endauth
