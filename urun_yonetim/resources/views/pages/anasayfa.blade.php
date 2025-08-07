@extends('layouts.app')

@section('title', 'Ana Sayfa')

@section('content')
<div class="row">
    <div class="col-12">
        <h1>Otomatik Menü Sistemi</h1>
        <p>Bu sayfa otomatik menü sistemi ile gösterilmektedir.</p>
        <p>Menü, dosya yapısından otomatik oluşturulmaktadır.</p>
        
        <div class="alert alert-info mt-4">
            <h5>Nasıl Çalışır?</h5>
            <ul>
                <li><code>resources/views/pages/</code> klasörüne .blade.php dosyaları ekleyin</li>
                <li>Alt klasörler oluşturun, dropdown menü olacak</li>
                <li>Otomatik olarak menüde görünecek</li>
            </ul>
        </div>
    </div>
</div>
@endsection