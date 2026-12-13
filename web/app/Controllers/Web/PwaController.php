<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Core\View;
use App\Models\Business;
use App\Services\SyncService;

final class PwaController extends Controller
{
    public function manifest(Request $request): never
    {
        $biz = (new Business())->getActive();
        $name = (string) ($biz['name'] ?? 'PlumbingPro ERP');
        $shortName = mb_substr($name, 0, 12);
        if (trim($shortName) === '') {
            $shortName = 'PlumbingPro';
        }

        $manifest = [
            'id' => View::url('/'),
            'name' => $name . ' — Dealer ERP',
            'short_name' => 'PlumbingPro',
            'description' => 'Mobile-first ERP, Fast POS, Cut-Length Pipe Inventory, Customer Khata & Double-Entry GST Accounting.',
            'start_url' => View::url('/dashboard'),
            'scope' => View::url('/'),
            'display' => 'standalone',
            'orientation' => 'any',
            'theme_color' => '#17365D',
            'background_color' => '#F5F7FA',
            'categories' => ['business', 'finance', 'productivity'],
            'icons' => [
                [
                    'src' => View::asset('icons/icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => View::asset('icons/icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => View::asset('icons/icon-maskable-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Fast POS Billing',
                    'short_name' => 'Fast POS',
                    'url' => View::url('/pos'),
                    'icons' => [['src' => View::asset('icons/icon-192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Inventory & Pipes',
                    'short_name' => 'Stock',
                    'url' => View::url('/inventory'),
                    'icons' => [['src' => View::asset('icons/icon-192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Customer Khata',
                    'short_name' => 'Parties',
                    'url' => View::url('/khata'),
                    'icons' => [['src' => View::asset('icons/icon-192.png'), 'sizes' => '192x192']],
                ],
            ],
        ];

        http_response_code(200);
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function syncBatch(Request $request): never
    {
        $operations = $request->input('operations', []);
        if (!is_array($operations)) {
            throw new ValidationException(['operations' => 'Operations must be an array.']);
        }

        $results = (new SyncService())->processBatch(Auth::businessId(), null, $operations);
        $this->json([
            'results' => $results,
            'server_time' => date('Y-m-d H:i:s'),
        ], 'PWA offline queue synchronized.');
    }
}
