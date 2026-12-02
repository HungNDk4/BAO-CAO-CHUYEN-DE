<x-admin::layouts>
    <x-slot:title>{{ trans('shop::atelier.title') }}</x-slot>
    <h1 class="text-xl font-bold">{{ trans('shop::atelier.title') }}</h1>
    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <form method="get" class="my-4 flex gap-3">
        <label>{{ trans('shop::atelier.day') }} <input type="date" name="day" value="{{ $day }}" required></label>
        <button class="secondary-button">{{ trans('shop::atelier.view') }}</button>
    </form>
    <form method="post" action="{{ route('admin.maison.open') }}" class="my-4 flex flex-wrap gap-3">
        @csrf
        <input type="hidden" name="day" value="{{ $day }}">
        <select name="salon" aria-label="{{ trans('shop::maison.pages.contact.field-salon') }}">
            @foreach (['hcm','hn','online'] as $salon)<option value="{{ $salon }}">{{ trans('shop::maison.pages.contact.salon-'.$salon) }}</option>@endforeach
        </select>
        <label>{{ trans('shop::atelier.hour') }} <input type="number" name="hour" min="9" max="20" value="10" required></label>
        <label>{{ trans('shop::atelier.capacity') }} <input type="number" name="capacity" min="1" max="100" value="1" required></label>
        <button class="primary-button">{{ trans('shop::atelier.open') }}</button>
    </form>
    @forelse ($slots as $slot)
        <section class="box-shadow mb-4 rounded bg-white p-4 dark:bg-gray-900">
            <h2 class="font-semibold">{{ $slot->starts_at }} · {{ trans('shop::maison.pages.contact.salon-'.$slot->salon) }} · {{ $slot->bookings->where('status','!=','cancelled')->count() }} / {{ $slot->capacity }}</h2>
            @foreach ($slot->bookings as $booking)
                <div class="my-3 border-t py-2">
                    <strong v-pre>{{ $booking->name }} · {{ $booking->phone }}</strong> <span v-pre>{{ $booking->email }}</span>
                    <p v-pre>{{ $booking->mood }}</p><p>{{ $booking->reference }} · {{ trans('shop::atelier.'.$booking->status) }}</p>
                    @if (in_array($booking->status, ['pending','confirmed']))
                        <form method="post" action="{{ route('admin.maison.update', $booking->id) }}" class="flex gap-3">
                            @csrf
                            @foreach ([$booking->status === 'pending' ? 'confirmed' : 'attended', 'cancelled'] as $next)
                                <button class="secondary-button" name="status" value="{{ $next }}">{{ trans('shop::atelier.'.$next) }}</button>
                            @endforeach
                        </form>
                    @endif
                </div>
            @endforeach
        </section>
    @empty
        <p>{{ trans('shop::atelier.empty') }}</p>
    @endforelse
</x-admin::layouts>
