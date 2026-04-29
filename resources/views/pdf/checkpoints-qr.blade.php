<!DOCTYPE html>
<html>

<head>
    <title>Cetak QR Code Patroli</title>
    <style>
        body {
            font-family: sans-serif;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }

        /* Styling menggunakan tabel agar layout tidak hancur */
        table.grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 20px;
            /* Jarak antar kotak */
        }

        td.card {
            width: 50%;
            /* Dibagi jadi 2 kolom */
            border: 2px dashed #999;
            text-align: center;
            padding: 20px 10px;
            vertical-align: top;
        }

        td.empty {
            border: none;
            /* Hilangkan border untuk sel kosong */
        }

        .qr-image {
            width: 160px;
            height: 160px;
            margin: 10px auto;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .uuid {
            font-size: 9px;
            color: #555;
        }
    </style>
</head>

<body>

    <div class="header">
        <h2>Label QR Code Titik Patroli Security</h2>
        <p>Cetak dan tempel label ini pada masing-masing pos/titik patroli.</p>
    </div>

    <table class="grid">
        {{-- Kita pecah data array menjadi per-baris isi 2 kolom menggunakan chunk(2) --}}
        @foreach ($checkpoints->chunk(2) as $row)
            <tr>
                @foreach ($row as $cp)
                    <td class="card">
                        <div class="title">{{ $cp->name }}</div>

                        <img class="qr-image"
                            src="data:image/svg+xml;base64,{{ base64_encode(QrCode::format('svg')->size(160)->generate($cp->location_code)) }}">

                        <div class="uuid">{{ $cp->location_code }}</div>
                    </td>
                @endforeach

                {{-- Jika baris terakhir cuma ada 1 data (ganjil), kita buat sel kosong sebagai pengisi --}}
                @if ($row->count() < 2)
                    <td class="card empty"></td>
                @endif
            </tr>
        @endforeach
    </table>

</body>

</html>
