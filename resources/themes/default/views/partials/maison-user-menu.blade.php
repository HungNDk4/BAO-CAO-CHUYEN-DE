@auth('customer')
    @php
        $maisonCustomer = auth()->guard('customer')->user();
    @endphp
    <div class="user-menu-wrap" data-user-menu>
        <button type="button" class="action-user" data-user-menu-toggle aria-expanded="false" aria-haspopup="menu" title="{{ $maisonCustomer->first_name }} · Tài khoản" aria-label="Tài khoản của tôi">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 20c1.8-3.6 5-5.2 8-5.2s6.2 1.6 8 5.2" />
            </svg>
        </button>

        <div class="user-dropdown" role="menu" hidden>
            <div class="user-dropdown-head">
                <strong>{{ $maisonCustomer->name }}</strong>
                <span>{{ $maisonCustomer->email }}</span>
            </div>
            <a href="{{ route('shop.customers.account.profile.index') }}" class="user-dropdown-link" role="menuitem">Hồ sơ cá nhân</a>
            <a href="{{ route('shop.customers.account.orders.index') }}" class="user-dropdown-link" role="menuitem">Đơn hàng của tôi</a>
            <form method="POST" action="{{ route('shop.customer.session.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="user-dropdown-link user-dropdown-logout" role="menuitem">Đăng xuất</button>
            </form>
        </div>
    </div>
@else
    <a href="{{ route('shop.customer.session.index') }}" class="action-user" title="Đăng nhập" aria-label="Đăng nhập tài khoản">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c1.8-3.6 5-5.2 8-5.2s6.2 1.6 8 5.2" />
        </svg>
    </a>
@endauth
