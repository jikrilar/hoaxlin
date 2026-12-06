<section class="hl-result__summary" aria-labelledby="result-heading" data-result-final>
    <h1 id="result-heading">Hasil analisis</h1>
    @include('partials.result.timestamps')
    @php
        $modelRelease = $modelRelease ?? null;
    @endphp
    <dl class="hl-result__metadata" data-model-release>
        <div><dt>Versi model analisis</dt><dd>{{ filled($result->model_version) ? $result->model_version : 'Tidak tersedia' }}@if($modelRelease !== null && $modelRelease['released_at_label'] !== null) · dirilis {{ $modelRelease['released_at_label'] }}@endif</dd></div>
        @if($modelRelease !== null && $modelRelease['released_at_label'] === null)
            <div><dt>Tanggal rilis model</dt><dd>Belum tersedia</dd></div>
        @endif
    </dl>
    <x-results.prediction :label="$result->label" :confidence="$result->confidence_score" />
    @if(filled($result->category))
        <p class="hl-result__category" data-result-category>Kategori: {{ \App\Support\NewsCategory::label($result->category) }} <span class="hl-result__hint">(perkiraan otomatis, bukan bagian dari prediksi model)</span></p>
    @endif
</section>
@include('partials.result.next-steps')
<x-results.explanation :result="$result" />
<section class="hl-result__section hl-result-evidence" aria-labelledby="evidence-heading">
    <h2 id="evidence-heading">Referensi terkait</h2>
    <p class="hl-result__hint">Referensi diambil dari <x-ui.term key="knowledge_base">basis pengetahuan</x-ui.term> yang digunakan saat analisis, bukan pencarian seluruh internet. Keterkaitan sumber tidak otomatis mendukung prediksi model.</p>
    @php
        $references = \App\View\Presenters\DetectionPresentation::evidence($submission->evidenceReferences);
        $evidenceUnavailable = \App\View\Presenters\DetectionPresentation::evidenceUnavailable($submission);
    @endphp
    @if($references->isEmpty())
        @if($evidenceUnavailable)
            <x-ui.empty-state message="Layanan referensi sedang tidak tersedia, sehingga pencarian rujukan tidak dapat diselesaikan. Ini bukan berarti tidak ada bukti; coba lagi nanti atau kirim ulang pemeriksaan." />
        @else
            <x-ui.empty-state message="Tidak ditemukan referensi yang cukup relevan pada basis pengetahuan saat ini." />
        @endif
    @else
        <ol class="hl-result-evidence__list">
            @foreach($references as $reference)
                <x-results.evidence-item :reference="$reference" />
            @endforeach
        </ol>
    @endif
</section>
