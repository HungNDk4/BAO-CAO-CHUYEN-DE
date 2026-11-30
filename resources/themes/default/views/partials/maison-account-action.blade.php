@auth('customer')
    @php
        $navCustomer = auth()->guard('customer')->user();
        $groupCode = $navCustomer?->group?->code ?? 'general';
        $navTierName = match ($groupCode) {
            'silver' => 'Hạng Bạc · Silver Atelier',
            'gold' => 'Hạng Vàng · Gold Collector',
            'platinum' => 'Hạng Bạch Kim · Noir Privé',
            default => 'Thành viên · Member',
        };
    @endphp
    <div class="account-menu">
        <a class="action-account" href="{{ route('shop.customers.account.profile.index') }}" aria-label="Hồ sơ khách hàng">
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
            <a href="{{ route('shop.customers.account.profile.index') }}">Hồ sơ &amp; Hạng thành viên</a>
            <a href="{{ route('shop.customers.account.orders.index') }}">Đơn hàng của tôi</a>
            <a href="{{ route('shop.customers.account.addresses.index') }}">Sổ địa chỉ</a>
            <form method="POST" action="{{ route('shop.customer.session.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="account-logout-btn">Đăng xuất</button>
            </form>
        </div>
    </div>
@else
    <a class="action-account" href="{{ route('shop.customer.session.index') }}" aria-label="Đăng nhập tài khoản">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c1.6-3.6 4.8-5.5 8-5.5s6.4 1.9 8 5.5" />
        </svg>
        <span class="account-name">Tài khoản</span>
    </a>
@endauth
