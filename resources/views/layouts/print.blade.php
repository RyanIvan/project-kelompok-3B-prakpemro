<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Cetak Dokumen') - SIAKAD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen py-6 px-4">

    <!-- Toolbar aksi (disembunyikan saat print) -->
    <div class="no-print max-w-4xl mx-auto mb-4 bg-white rounded-xl shadow-sm border border-gray-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="@yield('back_url')" class="inline-flex items-center gap-2 text-sm text-gray-700 hover:text-gray-900 bg-gray-100 hover:bg-gray-200 px-3.5 py-2 rounded-lg font-medium transition">
                <i class="fa-solid fa-arrow-left text-xs"></i> Kembali
            </a>
            @yield('toolbar_filters')
        </div>

        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 bg-blue-900 hover:bg-blue-800 text-white text-sm font-semibold px-4 py-2 rounded-lg shadow transition">
            <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
        </button>
    </div>

    <!-- Lembar Dokumen -->
    <div class="print-sheet max-w-4xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 p-8 sm:p-10">
        <!-- Kop Akademik -->
        <header class="border-b-2 border-gray-900 pb-4 mb-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-blue-950 text-yellow-400 rounded-full flex items-center justify-center text-2xl shrink-0">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-widest text-gray-500 font-semibold">Sistem Informasi Akademik (SIAKAD)</p>
                    <h1 class="text-xl font-bold text-gray-900 uppercase">@yield('doc_title')</h1>
                    <p class="text-xs text-gray-600">@yield('doc_subtitle')</p>
                </div>
            </div>
            <div class="text-right text-xs text-gray-500">
                <p>Tanggal Cetak</p>
                <p class="font-semibold text-gray-800">{{ ($printedAt ?? now())->format('d M Y, H:i') }}</p>
            </div>
        </header>

        @yield('content')
    </div>

</body>
</html>
