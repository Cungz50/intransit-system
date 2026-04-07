<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap per Cabang - Intransit System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .table-rekap thead { position: sticky; top: 0; z-index: 20; }
        .table-rekap th:first-child,
        .table-rekap td:first-child { position: sticky; left: 0; z-index: 10; }
        .table-rekap thead th:first-child { z-index: 30; }
        .table-rekap th, .table-rekap td { border: 1px solid #d1d5db; }

        .bg-header-main { background-color: #1f4e78; }
        .bg-m1  { background-color: #305496; }
        .bg-m2  { background-color: #305496; }
        .bg-m3  { background-color: #548235; }
        .bg-m4  { background-color: #548235; }
        .bg-m5  { background-color: #bf8f00; }
        .bg-m6  { background-color: #bf8f00; }
        .bg-m7  { background-color: #f4b084; color: #333 !important; }
        .bg-m8  { background-color: #f4b084; color: #333 !important; }
        .bg-m9  { background-color: #c65911; }
        .bg-m10 { background-color: #c65911; }
        .bg-m11 { background-color: #c00000; }
        .bg-m12 { background-color: #c00000; }

        .table-rekap tbody tr { transition: all 0.15s ease; }
        .table-rekap tbody tr:hover { background-color: #eff6ff !important; }
        .table-rekap tbody tr:hover td:first-child { background-color: #dbeafe !important; }

        .cell-active { outline: 2px solid #3b82f6; outline-offset: -2px; background-color: #dbeafe !important; }
        .heatmap-cell { transition: background-color 0.3s ease; }

        .tooltip-cell { position: relative; cursor: pointer; }
        .tooltip-cell .tip {
            display: none; position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%);
            background: #1e293b; color: white; padding: 4px 10px; border-radius: 6px;
            font-size: 11px; white-space: nowrap; z-index: 50; pointer-events: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .tooltip-cell .tip::after {
            content: ''; position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
            border: 5px solid transparent; border-top-color: #1e293b;
        }
        .tooltip-cell:hover .tip { display: block; animation: tipIn 0.2s ease; }

        .grand-total td { font-weight: 800 !important; background-color: #1e3a5f !important; color: white !important; }
        .grand-total td:first-child { background-color: #1e3a5f !important; }

        @keyframes fadeInUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes tipIn { from { opacity: 0; transform: translateX(-50%) translateY(4px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }
        .fade-in { animation: fadeInUp 0.4s ease both; }
        .fade-in-1 { animation-delay: 0.05s; }
        .fade-in-2 { animation-delay: 0.1s; }
        .fade-in-3 { animation-delay: 0.15s; }
        .fade-in-4 { animation-delay: 0.2s; }

        .filter-panel { max-height: 0; overflow: hidden; transition: max-height 0.3s ease, padding 0.3s ease; padding-top: 0; padding-bottom: 0; }
        .filter-panel.open { max-height: 500px; padding-top: 1rem; padding-bottom: 1rem; }

        .pill-check input:checked + span { background-color: #1f4e78; color: white; border-color: #1f4e78; }
        .pill-check span { transition: all 0.15s ease; }
        .pill-check:hover span { border-color: #3b82f6; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">

    <div class="max-w-[98%] mx-auto py-6">

        {{-- Top Bar --}}
        <div class="flex flex-col md:flex-row justify-between items-center bg-white p-4 rounded-xl shadow-sm mb-5 gap-4 fade-in">
            <div>
                <h1 class="text-xl font-bold text-gray-800">🏢 Rekap Intransit & Selisih BK</h1>
                <p class="text-xs text-gray-400 mt-0.5">Pivot per cabang • Tahun {{ $year }}</p>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('dashboard') }}" class="text-sm text-gray-500 hover:text-gray-800 transition-colors">← Dashboard</a>

                {{-- Year Dropdown --}}
                <form action="{{ route('rekap') }}" method="GET" id="year-form">
                    {{-- Carry over cabang filter --}}
                    @foreach($selectedCabang as $cab)
                        <input type="hidden" name="cabang[]" value="{{ $cab }}">
                    @endforeach
                    <div class="flex items-center gap-2">
                        <label for="year" class="text-sm font-semibold text-gray-600">Tahun:</label>
                        <select name="year" id="year" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" onchange="this.form.submit()">
                            @foreach($years as $y)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <button onclick="toggleFilter()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition-all flex items-center gap-1.5">
                    🏬 Filter Cabang
                    @if(count($selectedCabang) > 0)
                        <span class="bg-blue-600 text-white text-[10px] px-1.5 py-0.5 rounded-full font-bold">{{ count($selectedCabang) }}</span>
                    @endif
                </button>

                <a href="{{ route('rekap.export', ['year' => $year]) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-all shadow-sm hover:shadow-md flex items-center gap-1.5">
                    📥 Export Excel
                </a>
            </div>
        </div>

        {{-- Cabang Filter Panel --}}
        <div id="filter-panel" class="bg-white rounded-xl shadow-sm mb-5 px-5 filter-panel fade-in fade-in-1">
            <form action="{{ route('rekap') }}" method="GET" id="filter-form">
                <input type="hidden" name="year" value="{{ $year }}">

                <div class="mb-4">
                    <div class="flex items-center gap-3 mb-2">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">🏬 Pilih Cabang</p>
                        <button type="button" onclick="toggleAllCabang(true)" class="text-[10px] bg-gray-100 hover:bg-gray-200 px-2 py-0.5 rounded font-semibold text-gray-600">Pilih Semua</button>
                        <button type="button" onclick="toggleAllCabang(false)" class="text-[10px] bg-gray-100 hover:bg-gray-200 px-2 py-0.5 rounded font-semibold text-gray-600">Hapus Semua</button>
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto">
                        @foreach($allCabang as $cab)
                            <label class="pill-check cursor-pointer">
                                <input type="checkbox" name="cabang[]" value="{{ $cab }}" class="hidden cabang-cb"
                                    {{ in_array($cab, $selectedCabang) ? 'checked' : '' }}>
                                <span class="inline-block px-3 py-1 rounded-full border border-gray-300 text-xs font-semibold text-gray-600 select-none">
                                    {{ $cab }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @if($allCabang->isEmpty())
                        <p class="text-xs text-gray-400 italic">Belum ada data cabang</p>
                    @endif
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-semibold transition-all shadow-sm">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('rekap', ['year' => $year]) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-lg text-sm font-semibold transition-all">
                        Reset Cabang
                    </a>
                </div>
            </form>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-blue-500 fade-in fade-in-1">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Total Nilai Selisih</p>
                <p class="text-2xl font-bold text-blue-700 mt-1">Rp {{ number_format($grandNilai, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-amber-500 fade-in fade-in-2">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Total Nota</p>
                <p class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($grandNota, 0, ',', '.') }} nota</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-emerald-500 fade-in fade-in-3">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold">Cabang Terdampak</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $totalCabang }} cabang</p>
            </div>
        </div>

        {{-- Rekap Table --}}
        @php
            $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
            $hColors = ['bg-m1','bg-m2','bg-m3','bg-m4','bg-m5','bg-m6','bg-m7','bg-m8','bg-m9','bg-m10','bg-m11','bg-m12'];

            $grandMonths = array_fill(1, 12, ['nilai' => 0, 'nota' => 0]);
            foreach ($rekap as $r) {
                for ($mn = 1; $mn <= 12; $mn++) {
                    $grandMonths[$mn]['nilai'] += $r['months'][$mn]['nilai'];
                    $grandMonths[$mn]['nota']  += $r['months'][$mn]['nota'];
                }
            }
        @endphp
        <div class="bg-white rounded-xl shadow-sm overflow-hidden fade-in fade-in-4">
            <div class="overflow-x-auto max-h-[65vh]">
                <table class="table-rekap w-full text-center text-xs whitespace-nowrap">
                    <thead>
                        <tr>
                            <th colspan="{{ 1 + 24 + 2 }}" class="bg-header-main text-white py-3 text-base tracking-wide uppercase">
                                REKAP INTRANSIT & SELISIH BK | TAHUN {{ $year }}
                            </th>
                        </tr>
                        <tr class="text-white text-[11px]">
                            <th rowspan="2" class="bg-header-main px-4 py-2 uppercase align-middle min-w-[180px]">Cabang</th>
                            @foreach($months as $idx => $m)
                                <th colspan="2" class="{{ $hColors[$idx] }} px-2 py-1.5 uppercase">{{ $m }}</th>
                            @endforeach
                            <th colspan="2" class="bg-header-main px-4 py-1.5 uppercase">TOTAL</th>
                        </tr>
                        <tr class="text-white text-[10px]">
                            @foreach($months as $idx => $m)
                                <th class="{{ $hColors[$idx] }} px-2 py-1">Nilai</th>
                                <th class="{{ $hColors[$idx] }} px-2 py-1">Nota</th>
                            @endforeach
                            <th class="bg-header-main px-2 py-1">Nilai</th>
                            <th class="bg-header-main px-2 py-1">Nota</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 bg-white">
                        @forelse($rekap as $row)
                            <tr>
                                <td class="text-left px-3 py-2 font-semibold bg-gray-50 text-gray-800">{{ $row['cabang'] }}</td>
                                @for($i = 1; $i <= 12; $i++)
                                    @php
                                        $n = $row['months'][$i]['nilai'];
                                        $nota = $row['months'][$i]['nota'];
                                        $isEmpty = (!$n && !$nota);
                                        $intensity = $maxNilai > 0 ? min($n / $maxNilai, 1) : 0;
                                        $bgColor = $n ? sprintf('rgba(59, 130, 246, %.2f)', 0.08 + $intensity * 0.3) : '';
                                    @endphp
                                    <td class="px-2 py-1.5 heatmap-cell tooltip-cell {{ $isEmpty ? 'text-gray-300' : 'text-right font-semibold' }}"
                                        style="{{ $bgColor ? "background-color: $bgColor" : '' }}"
                                        onclick="highlightCell(this)">
                                        {{ $n ? number_format($n, 0, ',', '.') : '-' }}
                                        @if($n)
                                            <span class="tip">{{ $row['cabang'] }} • {{ $months[$i-1] }} {{ $year }}<br>Nilai: Rp {{ number_format($n, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5 {{ $isEmpty ? 'text-gray-300' : 'bg-gray-50/80 font-semibold' }} tooltip-cell"
                                        onclick="highlightCell(this)">
                                        {{ $nota ?: '-' }}
                                        @if($nota)
                                            <span class="tip">{{ $row['cabang'] }} • {{ $months[$i-1] }} {{ $year }}<br>Jumlah Nota: {{ $nota }}</span>
                                        @endif
                                    </td>
                                @endfor
                                <td class="px-3 py-2 font-bold text-right bg-blue-50 text-blue-800 tooltip-cell" onclick="highlightCell(this)">
                                    {{ $row['total_nilai'] ? number_format($row['total_nilai'], 0, ',', '.') : '-' }}
                                    @if($row['total_nilai'])
                                        <span class="tip">{{ $row['cabang'] }} — Total {{ $year }}<br>Rp {{ number_format($row['total_nilai'], 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 font-bold bg-blue-100 text-blue-900">
                                    {{ $row['total_nota'] ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="27" class="py-16 text-gray-400 font-medium text-base">
                                    <div class="text-4xl mb-2">📭</div>
                                    Tidak ada data untuk tahun {{ $year }}
                                </td>
                            </tr>
                        @endforelse

                        @if($rekap->isNotEmpty())
                            <tr class="grand-total">
                                <td class="text-left px-3 py-2.5 uppercase tracking-wide text-sm">TOTAL</td>
                                @for($i = 1; $i <= 12; $i++)
                                    <td class="px-2 py-2 text-right">{{ $grandMonths[$i]['nilai'] ? number_format($grandMonths[$i]['nilai'], 0, ',', '.') : '-' }}</td>
                                    <td class="px-2 py-2">{{ $grandMonths[$i]['nota'] ?: '-' }}</td>
                                @endfor
                                <td class="px-3 py-2.5 text-right text-sm" style="background-color: #0f2b47 !important;">{{ number_format($grandNilai, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-sm" style="background-color: #0f2b47 !important;">{{ number_format($grandNota, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 text-center text-xs text-gray-400 fade-in">
            Data tabel <span class="font-mono font-semibold">intransit</span> • Tahun {{ $year }}
        </div>
    </div>

    <script>
        function toggleFilter() {
            document.getElementById('filter-panel').classList.toggle('open');
        }

        @if(count($selectedCabang) > 0)
            document.getElementById('filter-panel').classList.add('open');
        @endif

        function toggleAllCabang(state) {
            document.querySelectorAll('.cabang-cb').forEach(cb => cb.checked = state);
        }

        let activeCell = null;
        function highlightCell(el) {
            if (activeCell) activeCell.classList.remove('cell-active');
            if (activeCell === el) { activeCell = null; return; }
            el.classList.add('cell-active');
            activeCell = el;
        }
        document.addEventListener('click', function(e) {
            if (activeCell && !e.target.closest('.tooltip-cell')) {
                activeCell.classList.remove('cell-active');
                activeCell = null;
            }
        });
    </script>

</body>
</html>
