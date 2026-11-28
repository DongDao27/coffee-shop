<x-user-layout>
    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-panel>
                <h1 class="text-2xl font-bold text-on-surface-600 mb-4">Xác minh email</h1>
                <p class="text-on-surface-600 mb-3">Tài khoản: {{ auth()->user()->email }}</p>
                @if($errors->any())<p role="alert" class="text-red-600">{{ $errors->first() }}</p>@endif
                @if(config('mail.default') === 'log')
                    <p class="text-on-surface-600 mb-4">Đang dùng mail log: thư được ghi vào storage/logs, không gửi đến hộp thư thật.</p>
                @elseif(config('mail.default') === 'array')
                    <p class="text-on-surface-600 mb-4">Máy chủ chưa bật gửi email xác minh.</p>
                @endif
                @if($localVerificationUrl ?? null)
                    <p class="mb-4"><a class="text-primary-600 underline" href="{{ $localVerificationUrl }}">Mở liên kết xác minh (local)</a></p>
                @endif
                @unless (in_array(config('mail.default'), ['array', 'log'], true))
                    <div class="mb-4 text-on-surface-500 py-4">
                        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
                    </div>
                @endunless

                @if (config('mail.default') !== 'array' && session('status') == 'verification-link-sent')
                    <div class="mb-4 font-medium text-on-surface-500">
                        {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                    </div>
                @endif

                <div class="mt-4 flex items-center gap-2">
                    @if (config('mail.default') !== 'array')
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf

                            <div>
                                <x-button type="submit">
                                    Gửi lại email xác minh
                                </x-button>
                            </div>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-secondary-button type="submit">
                            {{ __('Log Out') }}
                        </x-secondary-button>
                    </form>
                </div>
            </x-panel>
        </div>
    </div>
</x-user-layout>
