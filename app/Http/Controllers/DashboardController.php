<?php

namespace App\Http\Controllers;

use Google\Client;
use Google\Service\Sheets as GoogleSheets;

class DashboardController extends Controller
{
private function sheetData($sheetName)
{
    $spreadsheetId = env('GOOGLE_SHEET_ID');

    $client = new Client();
    $client->setApplicationName('Dashboard Produksi');
    $client->setScopes([GoogleSheets::SPREADSHEETS_READONLY]);
    $client->setAuthConfig(storage_path('app/google-service-account.json'));

    $service = new GoogleSheets($client);

    if ($sheetName === 'FACT_PAYLOAD') {
        $range = "'" . $sheetName . "'!A1:Z1500";
    } else {
        $range = "'" . $sheetName . "'!A1:Z300";
    }

    try {
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $rows = collect($response->getValues());
    } catch (\Exception $e) {
        return collect();
    }

    if ($rows->isEmpty()) {
        return collect();
    }

    $header = $rows->first();

    return $rows->slice(1)->map(function ($row) use ($header) {
        $headerCount = count($header);
        $row = array_slice($row, 0, $headerCount);
        $row = array_pad($row, $headerCount, null);

        return collect($header)->combine($row)->toArray();
    })->values();
}
    public function index()
    {
        date_default_timezone_set('Asia/Jakarta');

        $headerInfo = $this->sheetData('HEADER_INFO');
        $header = $headerInfo->first() ?? [];

        $summaryKpi = $this->sheetData('SUMMARY_KPI');
        $fleetOb = $this->sheetData('FLEET OB');
        $fleetCoal = $this->sheetData('FLEET COAL');
        $factPayload = $this->sheetData('FACT_PAYLOAD');
        $bestMonthly = $this->sheetData('BEST_MONTHLY');
        $payloadMonitor = $this->sheetData('PAYLOAD_MONITOR');
        $masterTarget = $this->sheetData('MASTER_TARGET');

        $tanggalDashboard = trim($header['TANGGAL'] ?? '');
        $shiftRaw = trim($header['SHIFT'] ?? '');

        if ($shiftRaw === '') {
            $shiftName = '-';
            $shiftFilter = '';
        } elseif ($shiftRaw === '1' || strtoupper($shiftRaw) === 'SHIFT 1') {
            $shiftName = 'SHIFT 1';
            $shiftFilter = '1';
        } elseif ($shiftRaw === '2' || strtoupper($shiftRaw) === 'SHIFT 2') {
            $shiftName = 'SHIFT 2';
            $shiftFilter = '2';
        } else {
            $shiftName = '-';
            $shiftFilter = '';
        }

        if ($tanggalDashboard !== '' && $shiftFilter !== '') {
            $factPayload = $factPayload->filter(function ($item) use ($shiftFilter, $tanggalDashboard) {
                return strtoupper(trim($item['SHIFT'] ?? '')) === strtoupper($shiftFilter)
                    && trim($item['TANGGAL'] ?? '') === $tanggalDashboard;
            })->values();
        } else {
            $factPayload = collect();
        }

        $week = $masterTarget
            ->where('PIT', 'PIT 2')
            ->where('TANGGAL', $tanggalDashboard)
            ->where('SHIFT', $shiftFilter)
            ->first()['WEEK'] ?? '-';

        $lastUpdateRaw = trim($header['LAST_UPDATE'] ?? '');
        $lastUpdateClean = trim(str_replace('WIB', '', $lastUpdateRaw));

        $lastUpdate = '-';
        $minutesDiff = 999;

        if ($lastUpdateClean !== '') {
            $timestamp = strtotime(date('Y-m-d') . ' ' . $lastUpdateClean);

            if ($timestamp) {
                $minutesDiff = (time() - $timestamp) / 60;
                $lastUpdate = date('H:i:s', $timestamp) . ' WIB';
            }
        }

        if ($minutesDiff < 0) {
            $minutesDiff = 999;
        }

        if ($minutesDiff <= 30) {
            $dataStatus = 'LIVE';
            $dataClass = 'live';
            $lastUpdateText = 'UPDATE ' . round($minutesDiff) . ' MENIT LALU';
        } elseif ($minutesDiff <= 60) {
            $dataStatus = 'STALE';
            $dataClass = 'stale';
            $lastUpdateText = 'UPDATE ' . round($minutesDiff) . ' MENIT LALU';
        } else {
            $dataStatus = 'NO UPDATE';
            $dataClass = 'dead';
            $lastUpdateText = 'TIDAK ADA UPDATE > 60 MENIT';
        }
  

        return view('dashboard', compact(
            'summaryKpi',
            'headerInfo',
            'fleetOb',
            'fleetCoal',
            'payloadMonitor',
            'factPayload',
            'bestMonthly',
            'shiftName',
            'shiftFilter',
            'tanggalDashboard',
            'week',
            'lastUpdate',
            'lastUpdateText',
            'dataStatus',
            'dataClass'
        ));
    }
}