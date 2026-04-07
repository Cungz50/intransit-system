<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Rekap - Intransit System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Agar pagination bawaan Tailwind Laravel default ngga berantakan tanpa setup css */
        nav[role="navigation"] { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        nav[role="navigation"] svg { height: 1.25rem; width: 1.25rem; }
    </style>
</head>

<body class="bg-gray-100 min-h-screen">

    <div class="max-w-7xl mx-auto py-12 px-4">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-end mb-8 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">📊 Dashboard Rekap</h1>
                <p class="text-gray-500 text-sm mt-1">Data rekap intransit & selisih BK</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('rekap') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors inline-block shadow-sm">
                    📈 Lihat Pivot & Export
                </a>
                <a href="{{ route('upload') }}" class="bg-white border text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-semibold transition-colors inline-block">
                    ← Upload
                </a>
            </div>
        </div>

        {{-- Search Bar --}}
        <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
            <form action="{{ route('dashboard') }}" method="GET" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No Nota, Cabang, Toko, Item..." 
                    class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm transition-all shadow-inner">
                <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-6 py-2 rounded-lg text-sm font-semibold transition-colors">
                    Cari
                </button>
                @if(request('search'))
                    <a href="{{ route('dashboard') }}" class="bg-red-50 hover:bg-red-100 text-red-600 px-6 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center justify-center">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 uppercase tracking-wider text-xs">
                            <th class="p-4 font-semibold">Tgl Kirim</th>
                            <th class="p-4 font-semibold">Cabang</th>
                            <th class="p-4 font-semibold">Toko</th>
                            <th class="p-4 font-semibold">No Nota</th>
                            <th class="p-4 font-semibold text-right">Qty SJ</th>
                            <th class="p-4 font-semibold text-right">Qty BPB</th>
                            <th class="p-4 font-semibold text-right text-red-500">Selisih</th>
                            <th class="p-4 font-semibold">Nama Item</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($data as $row)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">{{ $row->tgl_kirim ? \Carbon\Carbon::parse($row->tgl_kirim)->format('d M Y') : '-' }}</td>
                                <td class="p-4">
                                    <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded text-xs font-bold border">{{ $row->kdcab }}</span>
                                </td>
                                <td class="p-4">
                                    <span class="text-xs text-gray-400 block">{{ $row->kdtk }}</span>
                                    <span class="font-medium text-gray-700">{{ Str::limit($row->nama_toko, 25) }}</span>
                                </td>
                                <td class="p-4 font-mono font-medium text-blue-600">{{ $row->nonota }}</td>
                                <td class="p-4 text-right">{{ number_format($row->qty_sj) }}</td>
                                <td class="p-4 text-right">{{ number_format($row->qty_bpb) }}</td>
                                <td class="p-4 text-right">
                                    <span class="bg-red-50 text-red-600 px-2 flex-inline justify-center py-1 rounded text-xs font-bold whitespace-nowrap">
                                        {{ number_format($row->qty_selisih) }}
                                    </span>
                                </td>
                                <td class="p-4 text-gray-600">{{ Str::limit($row->nama_item, 35) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-12 text-center text-gray-400">
                                    <div class="text-4xl mb-2">📭</div>
                                    <p>Pencarian tidak ditemukan atau data masih kosong.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="p-4 border-t border-gray-100">
                <span class="text-xs text-gray-500">Menampilkan {{ $data->firstItem() ?? 0 }} - {{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data total</span>
            </div>
        </div>

        {{-- Pagination --}}
        <div>
            {{ $data->links() }}
        </div>

    </div>

</body>
</html>
