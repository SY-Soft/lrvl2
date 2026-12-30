<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? config('app.name', 'SY Soft'))</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> --}}

    @vite(['resources/css/app.css'])
    @livewireStyles

</head>
<body>

<div
    id="livewire-loading"
    class="position-fixed top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center"
    style="z-index: 99999; background: rgba(255,255,255,.65);"
>
    <div class="text-center">
        <div class="spinner-border" role="status"></div>
        <div class="mt-2">Загрузка...</div>
    </div>
</div>


    @include('partials.header')

    <main>
        @if (session('status'))
            <div class="container pt-4">
                <div class="alert alert-success d-flex align-items-center gap-2 mb-0" role="alert">
                    <i class="bi bi-check-circle"></i>
                    <div>{{ session('status') }}</div>
                </div>
            </div>
        @endif

            @yield('content')
            {{ $slot ?? '' }}
    </main>

    @include('partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    window.enableEcho = @json(app()->environment('local'));
</script>

@vite(['resources/js/app.js'])
@livewireScriptConfig

<script>
    document.addEventListener('livewire:init', () => {

        const loader = document.getElementById('livewire-loading');
        let requests = 0;

        const show = () => {
            requests++;

            loader.classList.remove('d-none');
            loader.classList.add('d-flex');
        };

        const hide = () => {
            requests--;

            if (requests <= 0) {
                requests = 0;

                loader.classList.remove('d-flex');
                loader.classList.add('d-none');
            }
        };

        Livewire.hook('request', ({ payload, succeed, fail }) => {

            const data = typeof payload === 'string'
                ? JSON.parse(payload)
                : payload;

            const component = data.components?.[0];

            const componentName = component?.snapshot
                ? JSON.parse(component.snapshot).memo.name
                : null;

            const isPolling =
                Array.isArray(component?.calls) && component.calls.length === 0 &&
                component?.updates && Object.keys(component.updates).length === 0;

            /*
console.log({
    componentName,
    isPolling,
    calls: component?.calls,
    updates: component?.updates,
    url: window.location.pathname,
});
*/
            const isWebSocketUpdate =
                componentName === 'active-price-change' &&
                component?.calls?.some(call =>
                    call.method === '__dispatch' &&
                    call.params?.[0] === 'echo:price-change,PriceChangeProgressUpdated'
                );

            if (isWebSocketUpdate ||
                (isPolling && ['products', 'active-price-change'].includes(componentName)) ||
                componentName === 'modules.product-price-change.livewire.bulk-cents-panel') {
                return;
            }

            show();

            succeed(() => hide());
            fail(() => hide());
        });

    });
</script>


</body>
</html>
