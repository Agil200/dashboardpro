@php
    $header = $headerInfo->first() ?? [];
    $bestMonthly = collect($bestMonthly ?? []);

    $ob = collect($summaryKpi)->firstWhere('MATERIAL', 'OB') ?? [];
    $coal = collect($summaryKpi)->firstWhere('MATERIAL', 'COAL') ?? [];

    $cleanNumber = function ($value) {
        if ($value === null || $value === '') return 0;

        $value = trim((string) $value);
        $value = str_replace('%', '', $value);
        $value = str_replace(' ', '', $value);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
            return (float) $value;
        }

        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
            return (float) $value;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
            return (float) $value;
        }

        return (float) $value;
    };

    $numFmt = function ($value, $dec = 0) use ($cleanNumber) {
        return number_format($cleanNumber($value), $dec, ',', '.');
    };

$percentValue = function ($value) use ($cleanNumber) {
    if ($value === null || trim((string) $value) === '') {
        return 0;
    }

    $rawValue = trim((string) $value);
    $number = $cleanNumber($value);

    // Jika dari Google Sheet sudah mengandung %, jangan dikali 100 lagi
    if (str_contains($rawValue, '%')) {
        return $number;
    }

    // Jika tidak ada tanda %, data dianggap berbentuk rasio
    return $number * 100;
};


$percentFmt = function ($value) use ($percentValue) {
    return round($percentValue($value)) . '%';
};


$barPercent = function ($value) use ($percentValue) {
    $number = $percentValue($value);

    // Lebar progress bar dibatasi 0–100%
    return min(max($number, 0), 100);
};

$percentFmtMtd = function ($value, $decimal = 2) use ($percentValue) { $number = $percentValue($value); return number_format($number, $decimal, ',', '.') . '%'; };

$statusClass = function ($value) use ($percentValue) {
    $number = $percentValue($value);

    if ($number >= 100) {
        return 'status-good';
    }

    if ($number >= 80) {
        return 'status-warning';
    }

    return 'status-danger';
};


$alarmClass = function ($value) use ($percentValue) {
    $number = $percentValue($value);

    if ($number >= 100) {
        return 'kpi-alarm-good';
    }

    if ($number >= 80) {
        return 'kpi-alarm-warning';
    }

    return 'kpi-alarm-danger';
};

    $fleetOb = collect($fleetOb ?? []);
    $fleetCoal = collect($fleetCoal ?? []);

    $obFleet = $fleetOb->filter(function ($row) use ($cleanNumber) {
        return !empty($row['UNIT']) && $cleanNumber($row['VALUE'] ?? 0) > 0;
    })->sortByDesc(function ($row) use ($cleanNumber) {
        return $cleanNumber($row['VALUE'] ?? 0);
    })->values();

    $coalFleet = $fleetCoal->filter(function ($row) use ($cleanNumber) {
        return !empty($row['UNIT']) && $cleanNumber($row['VALUE'] ?? 0) > 0;
    })->sortByDesc(function ($row) use ($cleanNumber) {
        return $cleanNumber($row['VALUE'] ?? 0);
    })->values();

    $obFleetValues = $obFleet->pluck('VALUE')->map(function ($value) use ($cleanNumber) {
        return $cleanNumber($value);
    })->values();

    $coalFleetValues = $coalFleet->pluck('VALUE')->map(function ($value) use ($cleanNumber) {
        return $cleanNumber($value);
    })->values();

    $obFleetColors = $obFleetValues->map(function ($value, $index) {
        if ($index === 0) return '#00a651';
        if ($index <= 2) return '#f5b700';
        return '#9aa5b1';
    })->values();

    $coalFleetColors = $coalFleetValues->map(function ($value, $index) {
        if ($index === 0) return '#f04b00';
        if ($index <= 2) return '#f5b700';
        return '#9aa5b1';
    })->values();

/* =========================
   TARGET BULANAN OVERBURDEN
========================= */

$obMonthlyTarget = $cleanNumber($ob['MONTHLY_TARGET'] ?? 0);
$obActualMtd = $cleanNumber($ob['ACTUAL_MTD'] ?? 0);

$obDifference = $obMonthlyTarget - $obActualMtd;

/* Surplus hanya jika target tersedia dan actual melebihi target */
$obIsOver = $obMonthlyTarget > 0
    && $obActualMtd > $obMonthlyTarget;

/* Angka selalu positif */
$obRemaining = abs($obDifference);


/* =========================
   TARGET BULANAN COAL
========================= */

$coalMonthlyTarget = $cleanNumber($coal['MONTHLY_TARGET'] ?? 0);
$coalActualMtd = $cleanNumber($coal['ACTUAL_MTD'] ?? 0);

$coalDifference = $coalMonthlyTarget - $coalActualMtd;

/* Surplus hanya jika target tersedia dan actual melebihi target */
$coalIsOver = $coalMonthlyTarget > 0
    && $coalActualMtd > $coalMonthlyTarget;

/* Angka selalu positif */
$coalRemaining = abs($coalDifference);


$obAchDaily = $barPercent($ob['ACH_DAILY'] ?? 0);
$coalAchDaily = $barPercent($coal['ACH_DAILY'] ?? 0);

@endphp

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Shiftly Production Monitoring</title>

<style>
*{box-sizing:border-box;}
html,body{width:100%;height:100%;margin:0;overflow:hidden;padding:0;}
body{background:#cfd8e3;font-family:Arial,sans-serif;}
.viewport{
    width:100vw;
    height:100vh;
    overflow:hidden;
    background:#dfe6ee;
    display:flex;
    justify-content:center;
    align-items:center;
}
.screen{width:1920px;height:1080px;padding:12px;overflow:hidden;background:linear-gradient(180deg,#f5f9fd 0%,#e4edf5 100%);transform-origin:top center;}

.header{
    height:68px;
    background:white;
    border-radius:16px;
    display:grid;
    grid-template-columns:360px 1fr 260px;
    align-items:center;
    padding:8px 24px;
    border:1px solid #d8e0ea;
    box-shadow:0 4px 14px #0002;
}
.logo{height:56px;object-fit:contain;}
.title{height:56px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;}
.title h1{margin:0;font-size:30px;color:#071f3f;font-weight:900;letter-spacing:1px;line-height:1;}
.title div{margin-top:5px;height:24px;min-width:250px;display:flex;align-items:center;justify-content:center;color:#ef1d1d;font-size:15px;font-weight:900;letter-spacing:.8px;border:3px solid #ef1d1d;border-radius:10px;padding:0 18px;line-height:1;}
.live-box{justify-self:end;display:flex;flex-direction:column;align-items:flex-end;gap:4px;}
.live-badge{background:#e9fff0;color:#087a2f;border:1px solid #8be2a6;padding:8px 14px;border-radius:20px;font-size:13px;font-weight:900;}
.live-badge.live{
    background:#e9fff0;
    color:#087a2f;
    border:1px solid #8be2a6;
}

.live-badge.stale{
    background:#fff8df;
    color:#9a6b00;
    border:1px solid #f5c542;
}

.live-badge.dead{
    background:#fff1f1;
    color:#c91818;
    border:1px solid #ff6b6b;
}

.live-badge.stale .live-dot{
    background:#f5b700;
    box-shadow:0 0 10px #f5b700;
}

.live-badge.dead .live-dot{
    background:#e12b2b;
    box-shadow:0 0 10px #e12b2b;
}

.live-dot{display:inline-block;width:9px;height:9px;background:#10c45c;border-radius:50%;margin-right:6px;box-shadow:0 0 10px #10c45c;}
.last-update{font-size:13px;font-weight:900;color:#52606d;letter-spacing:.3px;}

.status-info-row{
    position:relative;
    height:46px;
    margin:10px 0 8px 0;
}

.info{
    width:1180px;
    height:38px;
    margin:0px auto 18px auto;
    background:#06244a;
    border-radius:24px;
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:26px;
    font-size:20px;
    font-weight:800;
    box-shadow:0 3px 10px #0002;
}

#liveClock{
    min-width:120px;
    display:inline-block;
    text-align:left;
}

.info img{height:22px;margin-right:8px;vertical-align:middle;}

.operation-status{
    width:max-content;
    min-width:340px;
    height:38px;
    padding:0 18px;
    border-radius:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font-size:15px;
    font-weight:900;
    letter-spacing:.5px;
}

.operation-status{
    margin:12px auto 14px auto;
}

.operation-status span{
    width:10px;
    height:10px;
    border-radius:50%;
    display:inline-block;
}

.status-normal{
    background:#e9fff0;
    color:#087a2f;
    border:1px solid #8be2a6;
}

.status-normal span{
    background:#10c45c;
    box-shadow:0 0 8px #10c45c;
}

.status-waiting{
    background:#fff8df;
    color:#9a6b00;
    border:1px solid #f5c542;
}

.status-waiting span{
    background:#f5b700;
    box-shadow:0 0 8px #f5b700;
}

.status-critical{
    background:#fff1f1;
    color:#c91818;
    border:1px solid #ff6b6b;
}

.status-critical span{
    background:#e12b2b;
    box-shadow:0 0 8px #e12b2b;
}

.best{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:8px;}
.best-card{height:110px;min-height:86px;background:linear-gradient(135deg,#06244a 0%,#082f63 100%);border-radius:16px;display:flex;align-items:center;gap:16px;padding:14px 24px;color:white;border:1px solid #0d3b76;box-shadow:0 6px 18px rgba(0,0,0,.14);overflow:hidden;position:relative;}
.best-card::after{content:'';position:absolute;inset:0;background:linear-gradient(120deg,transparent,rgba(255,255,255,.08),transparent);transform:translateX(-100%);animation:shine 5s linear infinite;pointer-events:none;}
@keyframes shine{100%{transform:translateX(100%);}}
.best-photo img{width:64px;height:64px;object-fit:contain;background:white;border-radius:14px;padding:8px;}
.best-info{display:flex;flex-direction:column;justify-content:center;min-width:0;}
.best-name{font-size:22px;font-weight:900;color:white;line-height:1.1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.best-position{font-size:14px;color:#dbe7ff;font-weight:700;margin-top:4px;}
.best-achievement{margin-top:7px;background:#ffcf40;color:black;width:max-content;max-width:100%;padding:7px 18px;border-radius:10px;font-size:20px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}

.production-layout{
    display:grid;
    grid-template-columns:1.15fr 0.85fr;
    gap:10px;
    height:700px;
}
.right-stack{
    display:grid;
    grid-template-rows:375px 315px;
    gap:10px;
    height:700px;
}
.section,.target-panel{min-width:0;background:#f8fbff;border-radius:16px;padding:8px 10px;border:1px solid #d7dee8;box-shadow:0 6px 18px rgba(0,0,0,.08);overflow:hidden;backdrop-filter:blur(3px);}
.ob-full{height:100%;}
.coal-panel{height:100%;}
.target-panel{height:100%;background:white;padding:0;}

.section-title{display:flex;align-items:center;gap:12px;height:48px;}
.section-title img{height:44px;}
.section-title h2{margin:0;font-size:34px;font-weight:900;line-height:1;letter-spacing:.5px;}
.green{color:#07812b;}
.orange{color:#f04b00;}

.kpis{display:grid;grid-template-columns:1.2fr 1.2fr 1fr 1fr 1fr;gap:8px;margin-top:7px;}
.kpi{min-width:0;overflow:hidden;border:1px solid #d8d8d8;border-radius:12px;padding:7px;height:104px;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;}
.kpi-label{font-size:16px;font-weight:900;line-height:1.1;width:100%;white-space:normal;}
.kpi-value{font-size:31px;font-weight:900;margin-top:5px;line-height:1;width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.kpi-progress .kpi-value{font-size:33px;line-height:0.9;margin-top:2px;}
.kpi-unit{font-size:12px;font-weight:800;margin-top:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.achievement-kpi{
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:6px;
}

.ring{
    --p:0;
    --c:#07812b;
    width:72px;
    height:72px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    background:
        radial-gradient(closest-side,white 72%,transparent 73% 100%),
        conic-gradient(var(--c) calc(var(--p) * 1%),#d7d7d7 0);
    margin-top:8px;
}

.ring span{
    font-size:20px;
    font-weight:900;
}
.ring-green{--c:#07812b;}
.ring-orange{--c:#f04b00;}
.bar{height:10px;background:#d7d7d7;border-radius:20px;margin-top:8px;overflow:hidden;}
.fill-green{height:100%;background:linear-gradient(90deg,#07812b,#19aa45);}
.fill-orange{height:100%;background:linear-gradient(90deg,#f04b00,#ff7a1a);}
.status-good{color:#07812b;}
.status-warning{color:#c99700;}
.status-danger{color:#e12b2b;}
.kpi-alarm-good{background:#fff;border:1px solid #d8d8d8;}
.kpi-alarm-warning{background:#fff8df;border:2px solid #f5b700;}
.kpi-alarm-danger{background:#fff1f1;border:2px solid #e12b2b;box-shadow:0 0 12px rgba(225,43,43,.25);}

.chart-box{margin-top:8px;background:#fff;border-radius:12px;padding:8px 14px 12px 14px;border:1px solid #e3e8ef;overflow:hidden;}
.ob-full .chart-box{height:520px;}
.coal-panel .chart-box{height:255px;}
.fleet-rank-title{height:22px;font-size:15px;font-weight:900;text-align:center;color:#07812b;letter-spacing:.4px;gap:7px;margin-bottom:4px;}
.orange-text{color:#f04b00;}
.fleet-rank{
    height:calc(100% - 26px);
    display:flex;
    flex-direction:column;
    justify-content:flex-start;
    gap:6px;
    padding:3px 8px;
}
.fleet-rank-row{display:grid;grid-template-columns:105px 1fr 95px;align-items:center;gap:10px;}
.ob-full .fleet-rank-row{height:24px;}
.coal-panel .fleet-rank-row{height:34px;}
.fleet-rank-unit{font-size:16px;font-weight:900;color:#1f2937;text-align:right;white-space:nowrap;}
.coal-panel .fleet-rank-unit{font-size:18px;}
.fleet-rank-track{height:13px;background:#edf1f5;border-radius:20px;overflow:hidden;}
.coal-panel .fleet-rank-track{height:16px;}
.fleet-rank-fill{height:100%;border-radius:20px;}
.fleet-rank-value{font-size:16px;font-weight:900;color:#111;white-space:nowrap;}
.coal-panel .fleet-rank-value{font-size:18px;}

.empty-state{height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;align-items:center; position:relative;color:#9aa5b1;font-weight:900;font-size:22px;text-align:center;letter-spacing:.5px;}

.empty-state::before{
    content:'';
    position:absolute;
    width:260px;
    height:260px;
    border-radius:50%;
    background:rgba(6,36,74,.03);
}

.empty-state > *{
    position:relative;
    z-index:2;
}

.empty-icon{
    font-size:34px;
    margin-bottom:10px;
}

.empty-state small{
    font-size:14px;
    margin-top:6px;
}


.panel-title-green{height:42px;background:linear-gradient(90deg,#007c7c,#009b8f);color:white;text-align:center;padding:9px;font-size:20px;font-weight:900;letter-spacing:.5px;}
.target-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
    padding:8px;
    height:255px;
}
.target-box{border:1px solid #d7dee8;border-radius:14px;padding:12px;height:100%;background:#fff;}
.target-heading{font-size:21px;font-weight:900;color:#008000;margin-bottom:10px;}
.target-heading.orange{color:#f15a00;}
.target-row{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;}
.target-card{border:1px solid #d9dfe8;border-radius:12px;padding:6px;text-align:center;background:#fff;height:86px;display:flex;flex-direction:column;align-items:center;justify-content:center;}
.target-card div{font-size:15px;font-weight:800;}
.target-card h2{font-size:26px;margin:4px 0;line-height:1;}
.target-card span{font-size:13px;font-weight:800;}
/* KARTU SURPLUS OB DAN COAL */
.target-card.surplus-card{
    background:#e9fff0;
    border:2px solid #10c45c;
    box-shadow:0 0 10px rgba(16,196,92,.20);
}

.target-card.surplus-card div,
.target-card.surplus-card h2,
.target-card.surplus-card span{
    color:#087a2f;
}

.target-card.surplus-card h2{
    font-weight:900;
}


.running-info{
    margin-top:18px;
    height:42px;
    background:#061f3f;
    border-radius:14px;
    overflow:hidden;
    border:1px solid #123d76;
    position:relative;
}

.running-track{
    position:absolute;
    left:100%;
    top:50%;
    transform:translateY(-50%);
    white-space:nowrap;
    color:#fff;
    font-size:22px;
    font-weight:900;
    letter-spacing:.4px;
    animation:runningText 45s linear infinite;
}

@keyframes runningText{
    from{
        transform:translate(0,-50%);
    }
    to{
        transform:translate(-200%,-50%);
    }
}

.running-highlight{
    color:#ffd54a;
    font-weight:900;
}

.running-shift{
    color:#4fc3f7;
    font-weight:900;
}

.running-pit{
    color:#7cff7c;
    font-weight:900;
}

.running-ob{
    color:#00e676;
    font-weight:900;
}

.running-coal{
    color:#ff9800;
    font-weight:900;
}

.running-ach{
    color:#ffd54a;
    font-weight:900;
}

</style>
</head>

<body>
<div class="viewport">
<div class="screen" id="dashboardScreen">

<div class="header">

    <img class="logo" src="{{ asset('images/logo-ppa.png') }}">

    <div class="title">
        <h1>SHIFTLY PRODUCTION MONITORING</h1>
        <div>JOBSITE PT BUKIT ASAM</div>
    </div>

    <div class="live-box">
        <div class="live-badge {{ $dataClass }}">
            <span class="live-dot"></span>
            {{ $dataStatus }}
        </div>

        <div class="last-update">
            {{ $lastUpdateText }}
        </div>
    </div>

</div>
@php
$obDailyAch = $percentValue($ob['ACH_DAILY'] ?? 0);
$coalDailyAch = $percentValue($coal['ACH_DAILY'] ?? 0);

$totalActual =
    $cleanNumber($ob['DAILY_ACTUAL'] ?? 0) +
    $cleanNumber($coal['DAILY_ACTUAL'] ?? 0);

if ($totalActual <= 0) {
    $operationStatus = 'MENUNGGU UPDATE PRODUKSI';
    $operationClass = 'status-waiting';
}
elseif ($obDailyAch >= 80 || $coalDailyAch >= 80) {
    $operationStatus = 'TARGET PRODUKSI TERCAPAI';
    $operationClass = 'status-normal';
}
else {
    $operationStatus = 'TARGET HARIAN BELUM TERCAPAI';
    $operationClass = 'status-critical';
}
@endphp

<div class="operation-status {{ $operationClass }}">
    <span></span>
    {{ $operationStatus }}
</div>

<div class="info">
    <span><img src="{{ asset('images/calender.png') }}">{{ $tanggalDashboard ?? '-' }}</span><span>|</span>
    <span>WEEK {{ $week ?? '-' }}</span><span>|</span>
    <span><img src="{{ asset('images/shift.jpeg') }}">{{ $shiftName ?? '-' }}</span><span>|</span>
    <span><img src="{{ asset('images/location.png') }}">{{ $header['PIT'] ?? '-' }}</span><span>|</span>
    <span><img src="{{ asset('images/clock.png') }}"><span id="liveClock"></span></span>
</div>

    <div class="best">
        <div class="best-card">
            <div class="best-photo"><img src="{{ asset('images/trophy.jpeg') }}" alt=""></div>
            <div class="best-info">
                @php $operator = $bestMonthly->firstWhere('KATEGORI', 'OPERATOR'); @endphp
                <div class="best-name">{{ $operator['NAMA'] ?? 'BEST OPERATOR NOT SET' }}</div>
                <div class="best-position">{{ $operator['JABATAN'] ?? 'WAITING INPUT DATA' }}</div>
                <div class="best-achievement">{{ $operator['ACHIEVMENT'] ?? '-' }}</div>
            </div>
        </div>

        <div class="best-card">
            <div class="best-photo"><img src="{{ asset('images/trophy.jpeg') }}" alt=""></div>
            <div class="best-info">
                @php $gl = $bestMonthly->firstWhere('KATEGORI', 'GL'); @endphp
                <div class="best-name">{{ $gl['NAMA'] ?? 'BEST GL NOT SET' }}</div>
                <div class="best-position">{{ $gl['JABATAN'] ?? 'WAITING INPUT DATA' }}</div>
                <div class="best-achievement">{{ $gl['ACHIEVMENT'] ?? '-' }}</div>
            </div>
        </div>
    </div>

    <div class="production-layout">

        <div class="section ob-full">
            <div class="section-title">
                <img src="{{ asset('images/logo-overburden.jpeg') }}">
                <div><h2 class="green">OVERBURDEN</h2></div>
            </div>

            <div class="kpis">
                <div class="kpi">
                    <div class="kpi-label">DAILY ACTUAL</div>
                    <div class="kpi-value green">{{ $numFmt($ob['DAILY_ACTUAL'] ?? 0) }}</div>
                    <div class="kpi-unit">BCM</div>
                </div>

                <div class="kpi">
                    <div class="kpi-label">DAILY TARGET</div>
                    <div class="kpi-value">{{ $numFmt($ob['DAILY_TARGET'] ?? 0) }}</div>
                    <div class="kpi-unit">BCM</div>
                </div>

                <div class="kpi achievement-kpi {{ $alarmClass($ob['ACH_DAILY'] ?? 0) }}">
                    <div class="kpi-label">ACHIEVEMENT</div>
                    <div class="ring ring-green" style="--p:{{ $obAchDaily }}">
                        <span class="{{ $statusClass($ob['ACH_DAILY'] ?? 0) }}">{{ $percentFmt($ob['ACH_DAILY'] ?? 0) }}</span>
                    </div>
                </div>

                <div class="kpi kpi-progress">
                    <div class="kpi-label">WTD PROGRESS</div>
                    <div class="kpi-value">{{ $percentFmt($ob['ACH_WTD'] ?? 0) }}</div>
                    <div class="bar"><div class="fill-green" style="width:{{ $barPercent($ob['ACH_WTD'] ?? 0) }}%"></div></div>
                </div>

                <div class="kpi kpi-progress">
                    <div class="kpi-label">MTD PROGRESS</div>
                    <div class="kpi-value">{{ $percentFmtMtd($ob['ACH_MONTHLY_PROGRESS'] ?? 0) }}</div>
                    <div class="bar"><div class="fill-green" style="width:{{ $barPercent($ob['ACH_MONTHLY_PROGRESS'] ?? 0) }}%"></div></div>
                </div>
            </div>

            <div class="chart-box">
                <div class="fleet-rank-title">RANKING ALL FLEET OB</div>

                <div class="fleet-rank">
                    @if($obFleet->isEmpty())
                        <div class="empty-state empty-ob">
                            <div class="empty-icon">🚧</div>
                            <div>DATA OB BELUM TERSEDIA</div>
                            <small>MENUNGGU UPDATE PRODUKSI</small>
                        </div>
                    @else
                        @php $obMax = max($obFleetValues->toArray() ?: [1]); @endphp

                        @foreach($obFleet as $index => $row)
                            @php
                                $value = $cleanNumber($row['VALUE'] ?? 0);
                                $width = $obMax > 0 ? ($value / $obMax) * 100 : 0;
                                $color = $obFleetColors[$index] ?? '#16833a';
                            @endphp

                            <div class="fleet-rank-row">
                                <div class="fleet-rank-unit">{{ $row['UNIT'] ?? '-' }}</div>
                                <div class="fleet-rank-track">
                                    <div class="fleet-rank-fill" style="width:{{ $width }}%; background:{{ $color }}"></div>
                                </div>
                                <div class="fleet-rank-value">{{ $numFmt($value, 1) }}</div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        <div class="right-stack">

            <div class="section coal-panel">
                <div class="section-title">
                    <img src="{{ asset('images/logo-batubara.jpeg') }}">
                    <div><h2 class="orange">BATUBARA / COAL</h2></div>
                </div>

                <div class="kpis">
                    <div class="kpi">
                        <div class="kpi-label">DAILY ACTUAL</div>
                        <div class="kpi-value orange">{{ $numFmt($coal['DAILY_ACTUAL'] ?? 0) }}</div>
                        <div class="kpi-unit">Ton</div>
                    </div>

                    <div class="kpi">
                        <div class="kpi-label">DAILY TARGET</div>
                        <div class="kpi-value">{{ $numFmt($coal['DAILY_TARGET'] ?? 0) }}</div>
                        <div class="kpi-unit">Ton</div>
                    </div>

                    <div class="kpi achievement-kpi {{ $alarmClass($coal['ACH_DAILY'] ?? 0) }}">
                        <div class="kpi-label">ACHIEVEMENT</div>
                        <div class="ring ring-orange" style="--p:{{ $coalAchDaily }}">
                            <span class="{{ $statusClass($coal['ACH_DAILY'] ?? 0) }}">{{ $percentFmt($coal['ACH_DAILY'] ?? 0) }}</span>
                        </div>
                    </div>

<div class="kpi kpi-progress">
    <div class="kpi-label">WTD PROGRESS</div>

    <div class="kpi-value">
        {{ $percentFmt($coal['ACH_WTD'] ?? 0) }}
    </div>

    <div class="bar">
        <div
            class="fill-orange"
            style="width:{{ $barPercent($coal['ACH_WTD'] ?? 0) }}%">
        </div>
    </div>
</div>

<div class="kpi kpi-progress">
    <div class="kpi-label">MTD PROGRESS</div>

    <div class="kpi-value">
        {{ $percentFmtMtd($coal['ACH_MONTHLY_PROGRESS'] ?? 0) }}
    </div>

    <div class="bar">
        <div
            class="fill-orange"
            style="width:{{ $barPercent($coal['ACH_MONTHLY_PROGRESS'] ?? 0) }}%">
        </div>
    </div>
</div>

</div>

                <div class="chart-box">
                    <div class="fleet-rank-title orange-text">RANKING ALL FLEET COAL</div>

                    <div class="fleet-rank">
                        @if($coalFleet->isEmpty())
                            <div class="empty-state empty-coal">
                                <div class="empty-icon">🚧</div>
                                <div>DATA COAL BELUM TERSEDIA</div>
                                <small>MENUNGGU UPDATE PRODUKSI</small>
                            </div>
                        @else
                            @php $coalMax = max($coalFleetValues->toArray() ?: [1]); @endphp

                            @foreach($coalFleet as $index => $row)
                                @php
                                    $value = $cleanNumber($row['VALUE'] ?? 0);
                                    $width = $coalMax > 0 ? ($value / $coalMax) * 100 : 0;
                                    $color = $coalFleetColors[$index] ?? '#f04b00';
                                @endphp

                                <div class="fleet-rank-row">
                                    <div class="fleet-rank-unit">{{ $row['UNIT'] ?? '-' }}</div>
                                    <div class="fleet-rank-track">
                                        <div class="fleet-rank-fill" style="width:{{ $width }}%; background:{{ $color }}"></div>
                                    </div>
                                    <div class="fleet-rank-value">{{ $numFmt($value, 1) }}</div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            <div class="target-panel">
                <div class="panel-title-green">TARGET BULANAN PRODUKSI</div>

                <div class="target-grid">
                    <div class="target-box">
                        <div class="target-heading">OVERBURDEN (BCM)</div>

                        <div class="target-row">
                            <div class="target-card">
                                <div>MONTHLY TARGET</div>
                                <h2>{{ $numFmt($ob['MONTHLY_TARGET'] ?? 0) }}</h2>
                                <span>BCM</span>
                            </div>

                            <div class="target-card">
                                <div>ACTUAL MTD</div>
                                <h2>{{ $numFmt($ob['ACTUAL_MTD'] ?? 0) }}</h2>
                                <span>BCM</span>
                            </div>
                        </div>

                        <div class="target-row">
<div class="target-card achievement-main">
    <div>ACHIEVEMENT MTD</div>

<h2 class="{{ $statusClass($ob['ACH_MONTHLY_PROGRESS'] ?? 0) }}">
    {{ $percentFmtMtd($ob['ACH_MONTHLY_PROGRESS'] ?? 0) }}
</h2>
</div>

<div class="target-card remaining-main {{ $obIsOver ? 'surplus-card' : '' }}">
    <div>
        {{ $obIsOver ? 'SURPLUS' : 'REMAINING TARGET' }}
    </div>

    <h2>
        {{ $numFmt($obRemaining) }} BCM
    </h2>
</div>
                        </div>
                    </div>

                    <div class="target-box">
                        <div class="target-heading orange">BATUBARA / COAL (TON)</div>

                        <div class="target-row">
                            <div class="target-card">
                                <div>MONTHLY TARGET</div>
                                <h2>{{ $numFmt($coal['MONTHLY_TARGET'] ?? 0) }}</h2>
                                <span>Ton</span>
                            </div>

                            <div class="target-card">
                                <div>ACTUAL MTD</div>
                                <h2>{{ $numFmt($coal['ACTUAL_MTD'] ?? 0) }}</h2>
                                <span>Ton</span>
                            </div>
                        </div>

                        <div class="target-row">
 <div class="target-card achievement-main">
    <div>ACHIEVEMENT MTD</div>

<h2 class="{{ $statusClass($coal['ACH_MONTHLY_PROGRESS'] ?? 0) }}">
    {{ $percentFmtMtd($coal['ACH_MONTHLY_PROGRESS'] ?? 0) }}
</h2>
</div>

<div class="target-card remaining-main {{ $coalIsOver ? 'surplus-card' : '' }}">
    <div>
        {{ $coalIsOver ? 'SURPLUS' : 'REMAINING TARGET' }}
    </div>

    <h2>
        {{ $numFmt($coalRemaining) }} Ton
    </h2>
</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div class="running-info">
<div class="running-track">
    INFORMASI PRODUKSI |

    SHIFT
    <span class="running-shift">{{ $shiftName ?? '-' }}</span> |

    PIT
    <span class="running-pit">{{ $header['PIT'] ?? '-' }}</span> |

    OB ACTUAL
    <span class="running-ob">{{ $numFmt($ob['DAILY_ACTUAL'] ?? 0) }} BCM</span> |

    OB ACH
    <span class="running-ach">{{ $percentFmt($ob['ACH_DAILY'] ?? 0) }}</span> |

    COAL ACTUAL
    <span class="running-coal">{{ $numFmt($coal['DAILY_ACTUAL'] ?? 0) }} TON</span> |

    COAL ACH
    <span class="running-ach">{{ $percentFmt($coal['ACH_DAILY'] ?? 0) }}</span> |

UPDATED
<span class="running-highlight">{{ $lastUpdateText ?? 'NO UPDATE DATA' }}</span>
</div>
    </div>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function scaleDashboard(){
        const screen = document.getElementById('dashboardScreen');
        const scaleX = window.innerWidth / 1920;
        const scaleY = window.innerHeight / 1080;
        const scale = Math.min(scaleX, scaleY);
        screen.style.transform = 'scale(' + scale + ')';
    }

    function updateClock(){
        const clock = document.getElementById('liveClock');
        if (!clock) return;

        const now = new Date();
        const time = now.toLocaleTimeString('id-ID',{
            hour:'2-digit',
            minute:'2-digit',
            second:'2-digit'
        });

        clock.innerHTML = time + ' WIB';
    }

    scaleDashboard();
    updateClock();

    window.addEventListener('resize', scaleDashboard);

    setInterval(updateClock, 1000);

    setInterval(function(){
        window.location.reload();
    }, 60000);
});
</script>

</body>
</html>