{{-- FEATURE: LANDING-PAGE (not counted) | Landing page | OWNER: Adiyat Shaik --}}
<!-- FINAL CALL-TO-ACTION CARD -->
<section class="max-w-7xl mx-auto px-6 py-12">
    <div class="bg-[#111111] border border-[#222222] rounded-2xl p-12 md:p-16 text-center relative overflow-hidden my-8">
        <!-- Subtle background atmospheric glow -->
        <div class="absolute -top-32 left-1/2 -translate-x-1/2 w-96 h-96 bg-[#FF4D1F]/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 max-w-2xl mx-auto">
            <h2 class="font-headline-lg text-headline-lg text-white mb-3">
                Build your next project with the right skills.
            </h2>
            <p class="font-body-lg text-body-lg text-[#9CA3AF] mb-8">
                Join thousands of product teams and top-tier specialists delivering mission-critical work.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a class="w-full sm:w-auto bg-[#FF4D1F] hover:bg-[#E03E14] text-white px-8 py-3 rounded-xl font-label-md text-label-md font-semibold shadow-lg shadow-[#FF4D1F]/20 glow-orange transition-all active:scale-[0.98]" href="{{ route('register') }}">
                    Post a Project
                </a>
                <a class="w-full sm:w-auto bg-[#181818] border border-[#2F2F2F] hover:border-[#444444] text-white px-8 py-3 rounded-xl font-label-md text-label-md font-medium transition-all active:scale-[0.98]" href="{{ route('register') }}">
                    Find Work
                </a>
            </div>
        </div>
    </div>
</section>
