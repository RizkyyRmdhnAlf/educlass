<x-layouts.app title="Catat kehadiran" :scripts="['js/absen.js']">
    <section class="sheet pad stack" data-checkin data-url="{{ route('student.attendance.store', [], false) }}" data-token="{{ $token }}">
        <h1>Catat kehadiran</h1>
        <div class="result" data-result hidden aria-live="polite"></div>
        <div class="stack" data-forms>
            <p class="error" data-error role="alert" hidden></p>
            <form method="post" action="{{ route('student.attendance.store') }}" data-token-form>
                @csrf <input type="hidden" name="token" value="{{ $token }}">
                <button class="btn primary">Catat kehadiranku</button>
            </form>
            <p><a href="{{ route('student.attendance') }}">Pindai ulang atau ketik kode</a></p>
        </div>
    </section>
</x-layouts.app>
