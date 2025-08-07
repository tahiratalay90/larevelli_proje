<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
    <h4>{{ $pageData['title'] ?? 'Sayfa' }}</h4>
</div>
                <div class="card-body">
                    <p>{{ $pageData['content'] ?? 'İçerik yükleniyor...' }}</p>
                    <hr>
                    <small class="text-muted">Aktif Sayfa: {{ $currentPage }}</small>
                </div>
            </div>
        </div>
    </div>
</div>