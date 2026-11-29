<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />

        <link
            rel="preconnect"
            href="https://fonts.googleapis.com"
            crossorigin
        />

        <link
            rel="preconnect"
            href="https://fonts.gstatic.com"
            crossorigin
        />

        <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&family=DM+Serif+Display&display=swap"
            rel="stylesheet"
        />
    </head>

    <body style="font-family: inter;">
        <div style="max-width: 640px; margin-left: auto; margin-right: auto;">
            <div style="padding: 30px;">
                <!-- Email Header -->
                <div style="margin-bottom: 48px;">
                    @php
                        $logo = core()->getCurrentChannel()->logo_url;
                        $localLogoPath = Storage::disk('public')->exists('channel/1/logo.png')
                            ? Storage::disk('public')->path('channel/1/logo.png')
                            : null;
                        $isLocalHost = $logo && (str_contains($logo, 'localhost') || str_contains($logo, '127.0.0.1') || str_contains($logo, 'bagisto-store.com'));
                    @endphp
                    <a href="{{ route('shop.home.index') }}" style="text-decoration: none;">
                        @if (isset($message) && $localLogoPath && file_exists($localLogoPath))
                            <img
                                src="{{ $message->embed($localLogoPath) }}"
                                alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                                style="max-height: 44px; width: auto;"
                            />
                        @elseif ($logo && ! $isLocalHost)
                            <img
                                src="{{ $logo }}"
                                alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                                style="max-height: 44px; width: auto;"
                            />
                        @else
                            <span style="font-family: Georgia, 'Times New Roman', serif; font-size: 26px; font-weight: 700; letter-spacing: 2px; color: #A6864C;">
                                MAISON P&amp;H
                            </span>
                        @endif
                    </a>
                </div>

                <!-- Email Content -->
                {{ $slot }}

                <!-- Email Footer -->
                <p style="font-size: 16px;color: #202B3C;line-height: 24px;">
                    @lang('shop::app.emails.thanks', [
                        'link' => 'mailto:' . core()->getContactEmailDetails()['email'],
                        'email' => core()->getContactEmailDetails()['email'],
                        'style' => 'color: #2969FF;'
                    ])
                </p>
            </div>
        </div>
    </body>
</html>
