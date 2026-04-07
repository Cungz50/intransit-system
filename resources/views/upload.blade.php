<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intransit System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

    <div class="max-w-2xl mx-auto py-12 px-4">

        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-800">📦 Intransit System</h1>
            <p class="text-gray-500 text-sm mt-1">Upload Excel rekap intransit & selisih BK</p>
        </div>

        {{-- Stats Cards --}}
        <div class="grid grid-cols-3 gap-4 mb-8">
            <div class="bg-white rounded-xl p-4 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wide">Total Data</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wide">Total Cabang</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ $stats['cabang'] }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wide">Periode</p>
                <p class="text-sm font-semibold text-gray-700 mt-1">
                    @if($stats['periode']->min)
                        {{ \Carbon\Carbon::parse($stats['periode']->min)->format('M Y') }}
                        –
                        {{ \Carbon\Carbon::parse($stats['periode']->max)->format('M Y') }}
                    @else
                        -
                    @endif
                </p>
            </div>
        </div>

        {{-- Alert Success --}}
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl p-4 mb-4 text-sm">
                ✅ {{ session('success') }}
            </div>
        @endif

        @if(session('skipped'))
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-xl p-4 mb-4 text-sm">
                ⚠️ {{ session('skipped') }}
            </div>
        @endif

        @if(session('import_errors') && count(session('import_errors')))
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 mb-4 text-sm">
                <p class="font-semibold mb-1">❌ Ada error di beberapa baris:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 mb-4 text-sm">
                ❌ {{ session('error') }}
            </div>
        @endif

        {{-- Upload Form --}}
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-sm font-semibold text-gray-600 uppercase tracking-wide mb-4">Upload File Excel</h2>

            <form action="{{ route('upload.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div
                    class="border-2 border-dashed border-gray-200 rounded-xl p-8 text-center mb-4 hover:border-blue-400 transition-colors">
                    <input type="file" name="file" id="file" accept=".xlsx,.xls" class="hidden"
                        onchange="updateLabel(this)">
                    <label for="file" class="cursor-pointer">
                        <div class="text-4xl mb-2">📂</div>
                        <p class="text-sm font-medium text-gray-600" id="file-label">Klik untuk pilih file .xlsx</p>
                        <p class="text-xs text-gray-400 mt-1">Maksimal 10MB</p>
                    </label>
                </div>

                @error('file')
                    <p class="text-red-500 text-xs mb-3">{{ $message }}</p>
                @enderror

                <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl transition-colors text-sm">
                    🚀 Upload & Import
                </button>
            </form>
        </div>

        {{-- Nav ke Dashboard --}}
        <div class="mt-4 text-center">
            <a href="{{ route('dashboard') }}" class="text-sm text-blue-500 hover:underline">→ Lihat Dashboard Rekap</a>
        </div>

    </div>

    <script>
        function updateLabel(input) {
            const label = document.getElementById('file-label');
            label.textContent = input.files[0] ? input.files[0].name : 'Klik untuk pilih file .xlsx';
        }
    </script>

</body>

</html>