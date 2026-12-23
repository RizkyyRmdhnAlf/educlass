<x-layouts.base :title="$exam->title" :scripts="['js/ujian.js']">
    <script type="application/json" id="exam-data">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    <div class="exam" data-exam>
        <header class="exam-bar">
            <h1>{{ $exam->title }}</h1>
            <div class="save-state" data-save role="status">Jawaban tersimpan</div>
            <div class="timer" data-timer role="timer" aria-label="Sisa waktu">--.--</div>
        </header>
        <div class="exam-body">
            <main class="stack">
                <noscript><div class="note bad"><x-icon name="alert" /><div>Ujian memerlukan JavaScript. Aktifkan di pengaturan browser, lalu muat ulang.</div></div></noscript>
                <section class="question" data-question tabindex="-1" aria-live="off"></section>
                <div class="exam-nav">
                    <button type="button" class="btn" data-prev><x-icon name="left" />Sebelumnya</button>
                    <button type="button" class="btn" data-flag aria-pressed="false"><x-icon name="flag" size="18" />Ragu-ragu</button>
                    <button type="button" class="btn" data-next>Berikutnya<x-icon name="right" /></button>
                </div>
            </main>
            <aside class="ljk-panel" data-panel>
                <div class="ljk">
                    <header><h2>Lembar jawaban</h2><span class="num" data-count></span></header>
                    <div class="ljk-rows" data-rows></div>
                    <footer><button type="button" class="btn primary block" data-finish>Selesai dan kirim</button></footer>
                </div>
            </aside>
        </div>
        <nav class="sheet-toggle" aria-label="Lembar jawaban"><span class="num" data-count></span><button type="button" class="btn small" data-toggle-panel aria-expanded="false">Lembar jawaban</button></nav>
    </div>
    <dialog id="kirim" aria-labelledby="kirim-t"><div class="dialog-body">
        <h2 id="kirim-t">Kirim ujian?</h2>
        <div data-summary class="stack-s"></div>
        <p>Setelah dikirim, jawaban dikunci dan tidak bisa diubah.</p>
        <p class="error" data-submit-error role="alert" hidden></p>
        <div class="form-actions"><button type="button" class="btn primary" data-submit>Kirim ujian</button><button type="button" class="btn" data-close>Periksa lagi</button></div>
    </div></dialog>
</x-layouts.base>
