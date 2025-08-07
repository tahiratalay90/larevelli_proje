<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\View;

class PageManager extends Component
{
    public $currentPage = 'anasayfa';
    public $pageData = [];

    protected $listeners = ['loadPage'];

    public function mount()
    {
        $this->loadPage('anasayfa');
    }

    public function loadPage($page)
    {
        $this->currentPage = $page;
        
        // Sayfa verilerini yükle (şimdilik boş)
        $this->pageData = [
            'title' => ucwords(str_replace(['-', '_', '/'], ' ', $page)),
            'content' => $this->getPageContent($page)
        ];
    }

    private function getPageContent($page)
    {
        // Sayfa içeriğini belirle
        switch ($page) {
            case 'anasayfa':
                return 'Ana Sayfa İçeriği - Dashboard';
            case 'hakkimizda':
                return 'Hakkımızda Sayfası İçeriği';
            case 'urunler/urun_tesbit':
                return 'Ürün Tesbit Sayfası İçeriği';
            case 'hizmetler/web-tasarim':
                return 'Web Tasarım Hizmetleri İçeriği';
            default:
                return 'Sayfa içeriği yükleniyor...';
        }
    }

    public function render()
    {
        return view('livewire.page-manager');
    }
}