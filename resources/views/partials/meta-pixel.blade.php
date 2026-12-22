{{-- Meta Pixel. The ID is set in admin, Settings. Not on the password reset page: its address holds the secret link. --}}
@php($pixel = (string) \App\Models\Setting::get('meta_pixel_id'))
@if(ctype_digit($pixel) && ! request()->routeIs('password.reset'))
    @if($noscript ?? false)
        <noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $pixel }}&ev=PageView&noscript=1"></noscript>
    @else
        <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window,document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '{{ $pixel }}');
        fbq('track', 'PageView');
        @if($event = session('pixel_event'))
            @php([$name, $data, $options] = [$event['name'], $event['data'], (object) array_filter(['eventID' => $event['id']])])
            fbq('track', @json($name), @json($data), @json($options));
        @endif
        </script>
    @endif
@endif
