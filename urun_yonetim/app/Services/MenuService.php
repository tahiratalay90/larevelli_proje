<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    private static $jsonPath = 'menu-order.json';
    
    public static function generateMenuFromFiles()
    {
        $pagesPath = resource_path('views/pages');
        
        if (!File::exists($pagesPath)) {
            File::makeDirectory($pagesPath, 0755, true);
        }
        
        // Dosya sisteminden menüleri keşfet
        $discoveredMenus = self::discoverPages($pagesPath);
        
        // JSON dosyasını güncelle/oluştur
        $menuConfig = self::updateMenuConfig($discoveredMenus);
        
        // Menüyü oluştur ve sırala
        return self::buildSortedMenu($menuConfig);
    }
    
    private static function discoverPages($pagesPath)
    {
        $discovered = [
            'main_files' => [],
            'sub_files' => []
        ];
        
        // Ana seviye dosyalar
        $files = File::files($pagesPath);
        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $fileName = str_replace('.blade.php', '', $file->getFilename());
                $discovered['main_files'][] = [
                    'file_name' => $fileName,
                    'display_name' => ucwords(str_replace(['-', '_'], ' ', $fileName))
                ];
            }
        }
        
        // Klasörler ve alt dosyalar
        $directories = File::directories($pagesPath);
        foreach ($directories as $directory) {
            $dirName = basename($directory);
            $discovered['sub_files'][$dirName] = [];
            
            $subFiles = File::files($directory);
            foreach ($subFiles as $subFile) {
                if ($subFile->getExtension() === 'php') {
                    $subFileName = str_replace('.blade.php', '', $subFile->getFilename());
                    $discovered['sub_files'][$dirName][] = [
                        'file_name' => $subFileName,
                        'display_name' => ucwords(str_replace(['-', '_'], ' ', $subFileName))
                    ];
                }
            }
        }
        
        return $discovered;
    }
    
    private static function updateMenuConfig($discovered)
    {
        // Mevcut JSON'u oku
        $currentConfig = [];
        if (Storage::exists(self::$jsonPath)) {
            $currentConfig = json_decode(Storage::get(self::$jsonPath), true);
        }
        
        // Varsayılan yapı
        if (!isset($currentConfig['main_menu'])) $currentConfig['main_menu'] = [];
        if (!isset($currentConfig['sub_menus'])) $currentConfig['sub_menus'] = [];
        
        $updated = false;
        
        // 1. SİLİNMİŞ DOSYALARI TEMİZLE
        $discoveredMainFiles = array_column($discovered['main_files'], 'file_name');
        $discoveredDirectories = array_keys($discovered['sub_files']); // KLASÖR İSİMLERİ
        
        // Tüm olması gereken main menu öğeleri (dosyalar + klasörler)
        $allMainItems = array_merge($discoveredMainFiles, $discoveredDirectories);
        
        $oldMainMenuCount = count($currentConfig['main_menu']);
        
        $currentConfig['main_menu'] = array_filter($currentConfig['main_menu'], function($item) use ($allMainItems) {
            return in_array($item['file_name'], $allMainItems);
        });
        
        // Array indekslerini yeniden düzenle
        $currentConfig['main_menu'] = array_values($currentConfig['main_menu']);
        
        if (count($currentConfig['main_menu']) < $oldMainMenuCount) {
            $updated = true;
        }
        
        // Alt menülerden silinmiş dosyaları temizle
        foreach ($currentConfig['sub_menus'] as $dirName => $subItems) {
            if (!isset($discovered['sub_files'][$dirName])) {
                // Klasör silinmişse tamamen kaldır
                unset($currentConfig['sub_menus'][$dirName]);
                $updated = true;
            } else {
                // Klasör var ama içindeki dosyalar silinmiş olabilir
                $discoveredSubFiles = array_column($discovered['sub_files'][$dirName], 'file_name');
                $oldSubCount = count($subItems);
                
                $currentConfig['sub_menus'][$dirName] = array_filter($subItems, function($item) use ($discoveredSubFiles) {
                    return in_array($item['file_name'], $discoveredSubFiles);
                });
                
                // Array indekslerini yeniden düzenle
                $currentConfig['sub_menus'][$dirName] = array_values($currentConfig['sub_menus'][$dirName]);
                
                if (count($currentConfig['sub_menus'][$dirName]) < $oldSubCount) {
                    $updated = true;
                }
                
                // Alt menü boşsa klasörü kaldır
                if (empty($currentConfig['sub_menus'][$dirName])) {
                    unset($currentConfig['sub_menus'][$dirName]);
                    $updated = true;
                }
            }
        }
        
        // 2. YENİ DOSYALARI EKLE (MEVCUT SIRALARİ ELLEME)
        foreach ($discovered['main_files'] as $fileInfo) {
            $exists = false;
            foreach ($currentConfig['main_menu'] as $existingItem) {
                if ($existingItem['file_name'] === $fileInfo['file_name']) {
                    $exists = true;
                    break;
                }
            }
            
            // Yeni dosya ise ekle
            if (!$exists) {
                // Son sıra numarasını bul
                $maxOrder = 0;
                foreach ($currentConfig['main_menu'] as $item) {
                    if (isset($item['order']) && $item['order'] > $maxOrder) {
                        $maxOrder = $item['order'];
                    }
                }
                
                $currentConfig['main_menu'][] = [
                    'file_name' => $fileInfo['file_name'],
                    'display_name' => $fileInfo['display_name'],
                    'order' => $maxOrder + 10,
                    'icon' => self::getDefaultIcon($fileInfo['file_name']),
                    'active' => true
                ];
                $updated = true;
            }
        }
        
        // 3. YENİ KLASÖRLERI MAIN_MENU'YE EKLE
        foreach ($discovered['sub_files'] as $dirName => $subFiles) {
            $exists = false;
            foreach ($currentConfig['main_menu'] as $existingItem) {
                if ($existingItem['file_name'] === $dirName) {
                    $exists = true;
                    break;
                }
            }
            
            // Yeni klasör ise main_menu'ye ekle
            if (!$exists) {
                // Son sıra numarasını bul
                $maxOrder = 0;
                foreach ($currentConfig['main_menu'] as $item) {
                    if (isset($item['order']) && $item['order'] > $maxOrder) {
                        $maxOrder = $item['order'];
                    }
                }
                
                $currentConfig['main_menu'][] = [
                    'file_name' => $dirName,
                    'display_name' => ucwords(str_replace(['-', '_'], ' ', $dirName)),
                    'order' => $maxOrder + 10,
                    'icon' => self::getDefaultIcon($dirName),
                    'active' => true
                ];
                $updated = true;
            }
            
            // Alt menü dosyalarını kontrol et
            if (!isset($currentConfig['sub_menus'][$dirName])) {
                $currentConfig['sub_menus'][$dirName] = [];
            }
            
            foreach ($subFiles as $subFileInfo) {
                $exists = false;
                foreach ($currentConfig['sub_menus'][$dirName] as $existingSubItem) {
                    if ($existingSubItem['file_name'] === $subFileInfo['file_name']) {
                        $exists = true;
                        break;
                    }
                }
                
                // Yeni alt dosya ise ekle
                if (!$exists) {
                    // Son sıra numarasını bul
                    $maxSubOrder = 0;
                    foreach ($currentConfig['sub_menus'][$dirName] as $item) {
                        if (isset($item['order']) && $item['order'] > $maxSubOrder) {
                            $maxSubOrder = $item['order'];
                        }
                    }
                    
                    $currentConfig['sub_menus'][$dirName][] = [
                        'file_name' => $subFileInfo['file_name'],
                        'display_name' => $subFileInfo['display_name'],
                        'order' => $maxSubOrder + 10,
                        'active' => true
                    ];
                    $updated = true;
                }
            }
        }
        
        // 4. SIRALAMAsi OLMAYANLARA VARSAYıLAN SıRA VER
        foreach ($currentConfig['main_menu'] as &$mainItem) {
            if (!isset($mainItem['order'])) {
                $mainItem['order'] = 999;
                $updated = true;
            }
        }
        
        foreach ($currentConfig['sub_menus'] as $dirName => &$subItems) {
            foreach ($subItems as &$subItem) {
                if (!isset($subItem['order'])) {
                    $subItem['order'] = 999;
                    $updated = true;
                }
            }
        }
        
        // JSON dosyasını güncelle
        if ($updated) {
            Storage::put(self::$jsonPath, json_encode($currentConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        return $currentConfig;
    }
    
    private static function getDefaultIcon($fileName)
    {
        $iconMap = [
            'anasayfa' => 'fas fa-home',
            'hakkimizda' => 'fas fa-info-circle',
            'hizmetler' => 'fas fa-cogs',
            'urunler' => 'fas fa-box',
            'galeri' => 'fas fa-images',
            'iletisim' => 'fas fa-phone',
            'blog' => 'fas fa-blog',
            'haberler' => 'fas fa-newspaper'
        ];
        
        return $iconMap[$fileName] ?? 'fas fa-file';
    }
    
    private static function buildSortedMenu($config)
    {
        $menu = [];
        
        // Ana menü öğelerini sırala
        usort($config['main_menu'], function($a, $b) {
            $orderA = $a['order'] ?? 999;
            $orderB = $b['order'] ?? 999;
            return $orderA <=> $orderB;
        });
        
        // Ana menü öğelerini işle
        foreach ($config['main_menu'] as $mainItem) {
            if (!isset($mainItem['active']) || !$mainItem['active']) continue;
            
            $menuItem = [
                'name' => $mainItem['display_name'],
                'url' => $mainItem['file_name'] === 'anasayfa' ? '/' : '/' . $mainItem['file_name'],
                'icon' => $mainItem['icon'] ?? null,
                'children' => []
            ];
            
            // Alt menü varsa ekle
            if (isset($config['sub_menus'][$mainItem['file_name']])) {
                $subItems = $config['sub_menus'][$mainItem['file_name']];
                
                // Alt menüyü sırala
                usort($subItems, function($a, $b) {
                    $orderA = $a['order'] ?? 999;
                    $orderB = $b['order'] ?? 999;
                    return $orderA <=> $orderB;
                });
                
                foreach ($subItems as $subItem) {
                    if (!isset($subItem['active']) || $subItem['active']) {
                        $menuItem['children'][] = [
                            'name' => $subItem['display_name'],
                            'url' => '/' . $mainItem['file_name'] . '/' . $subItem['file_name']
                        ];
                    }
                }
            }
            
            $menu[] = $menuItem;
        }
        
        return $menu;
    }
}