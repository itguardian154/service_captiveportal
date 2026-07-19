<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdController extends Controller
{
    private function getStoragePath()
    {
        return storage_path('app/ads.json');
    }

    private function loadAds()
    {
        $path = $this->getStoragePath();
        if (file_exists($path)) {
            $content = file_get_contents($path);
            return json_decode($content, true) ?: [];
        }
        return [];
    }

    private function saveAds($ads)
    {
        $path = $this->getStoragePath();
        file_put_contents($path, json_encode($ads, JSON_PRETTY_PRINT));
    }

    public function getActive()
    {
        $ads = $this->loadAds();
        $active = array_values(array_filter($ads, function($ad) {
            return isset($ad['isActive']) && $ad['isActive'] === true;
        }));

        return response()->json([
            'success' => true,
            'data' => $active
        ]);
    }

    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => $this->loadAds()
        ]);
    }

    public function store(Request $request)
    {
        $ads = $this->loadAds();
        $newAd = $request->all();
        $ads[] = $newAd;
        $this->saveAds($ads);

        return response()->json([
            'success' => true,
            'message' => 'Iklan tersimpan'
        ]);
    }

    public function update(Request $request, $id)
    {
        $ads = $this->loadAds();
        foreach ($ads as $key => $ad) {
            if (isset($ad['id']) && $ad['id'] == $id) {
                $ads[$key] = $request->all();
                $this->saveAds($ads);
                return response()->json([
                    'success' => true,
                    'message' => 'Iklan diupdate'
                ]);
            }
        }
        return response()->json(['success' => false, 'message' => 'Iklan tidak ditemukan'], 404);
    }

    public function destroy($id)
    {
        $ads = $this->loadAds();
        $newAds = array_values(array_filter($ads, function($ad) use ($id) {
            return !(isset($ad['id']) && $ad['id'] == $id);
        }));
        $this->saveAds($newAds);

        return response()->json([
            'success' => true,
            'message' => 'Iklan dihapus'
        ]);
    }
}