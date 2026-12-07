<div class="flex flex-col-reverse md:flex-row min-h-screen">

    <!-- Left Branding Panel (Matches Landing Page) -->
    <div class="w-full md:w-1/2 bg-primary flex flex-col pt-8 md:pt-12 relative overflow-hidden">
        <div class="text-left px-8 md:px-12 z-10 flex flex-col items-start">
            <img src="{{ asset('images/clinic-logo.png') }}" alt="Logo" class="h-24 md:h-32 w-auto object-contain mb-4">
            <h1 class="text-3xl md:text-5xl font-bold text-surface opacity-100 leading-tight text-blue">Trusted Care</h1>
            <h1 class="text-3xl md:text-5xl font-bold text-surface opacity-100 leading-tight text-blue">for Your <span class="text-secondary text-red"> Beloved Pets</span></h1>
            <p class="text-surface text-lg md:text-lg opacity-80 leading-tight mt-5">We provide quality veterinary care, from routine checkups to specialized treatment, because they are family.</p>
        </div>

        <div class="mt-auto w-full flex items-end justify-center">
            <img src="{{ asset('images/DogCat.png') }}" alt="DogCat" class="w-full max-h-[40vh] md:max-h-[50vh] object-contain object-bottom">
        </div>
    </div>

    <!-- Right Reset Password Form -->
    <div class="w-full md:w-1/2 bg-background flex items-center justify-center p-6 md:p-12">
        <div class="w-full max-w-md bg-surface rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.12)] p-8 md:p-10">

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm text-center font-medium shadow-sm">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="mb-8">
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="text-red" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                    <h2 class="text-3xl font-extrabold text-blue">Reset Password</h2>
                </div>
                <p class="text-gray-500 mt-2 font-medium text-sm">Create a new password for <span class="font-bold text-gray-700">{{ $email }}</span></p>
            </div>

            <form wire:submit="resetPassword" class="flex flex-col gap-5">
                <!-- New Password -->
                <div>
                    <label class="block text-sm font-bold text-blue mb-2">New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        </div>

                        <input type="{{ $showPassword ? 'text' : 'password' }}" wire:model="password" class="w-full pl-12 pr-12 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-primary shadow-[0_4px_10px_-2px_rgba(0,0,0,0.08)]" placeholder="Minimum 8 characters" required>
                    
                        <button type="button" wire:click="togglePassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-primary hover:text-gray-700">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0l-3.29-3.29"></path></svg>
                        </button>
                    </div>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label class="block text-sm font-bold text-blue mb-2">Confirm New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>

                        <input type="{{ $showPassword ? 'text' : 'password' }}" wire:model="password_confirmation" class="w-full pl-12 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-primary shadow-[0_4px_10px_-2px_rgba(0,0,0,0.08)]" placeholder="Re-enter your new password" required>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                        wire:loading.attr="disabled"
                        wire:target="resetPassword"
                        class="w-full bg-red text-white font-bold py-3 rounded-lg mt-2 hover:bg-red-700 disabled:opacity-60 transition flex justify-center items-center gap-2 shadow-md cursor-pointer">
                    <span wire:loading.remove wire:target="resetPassword">Update Password</span>
                    <span wire:loading wire:target="resetPassword">Updating Password...</span>
                </button>
            </form>

            <p class="mt-8 text-sm text-center text-gray-500 font-medium">
                <a href="{{ route('login') }}" class="text-blue font-bold hover:underline">Cancel and return to Log In</a>
            </p>

        </div>
    </div>

</div>