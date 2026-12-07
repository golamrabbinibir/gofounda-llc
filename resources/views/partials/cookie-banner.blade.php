<div x-data="{ show: false }" x-init="try { show = !localStorage.getItem('cookie_ok') } catch (e) { show = false }" x-show="show" x-cloak x-transition
     class="fixed inset-x-3 bottom-3 z-50 mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl sm:bottom-5 sm:flex sm:items-center sm:gap-4">
    <p class="text-sm text-slate-600">We use essential cookies to keep you signed in and to make the site work. See our <a href="{{ route('privacy') }}" class="font-semibold text-brand-700 underline">Privacy Policy</a>.</p>
    <button type="button" @click="try { localStorage.setItem('cookie_ok', '1') } catch (e) {}; show = false" class="btn-primary mt-3 w-full shrink-0 justify-center sm:mt-0 sm:w-auto">Got it</button>
</div>
