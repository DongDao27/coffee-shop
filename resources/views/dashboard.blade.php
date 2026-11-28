<x-user-layout>
    <x-slot name="page_title">
        {{ __('Dashboard') }}
    </x-slot>

    <section>
        <x-panel :header="__('Dashboard')">
            <div class="flex flex-wrap gap-4 mb-5 text-primary-600">
                @can('manage-catalog')
                    <a class="underline" href="{{ route('manage.products.index') }}">Quản lý sản phẩm</a>
                    <a class="underline" href="{{ route('product-images.index') }}">{{ __('Product images') }}</a>
                @endcan
                <a class="underline" href="{{ route('apiTokens.index') }}">API Tokens</a>
            </div>
            <div class="text-on-surface-600">
                <span>{{ __('Hello') }}</span>
                <b>{{ auth()->user()->name }},</b>
                <span>{{ __("You're logged in!") }}</span>
            </div>
        </x-panel>
    </section>
</x-user-layout>
