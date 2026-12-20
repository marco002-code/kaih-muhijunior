@extends('layouts.app')

@section('title', 'Catat 7 KAIH Harian')

@section('content')
@php
    $cardThemes = [
        'bangun_pagi'   => ['bg' => 'bg-amber-50',   'border' => 'border-amber-200',   'badge' => 'bg-amber-500 text-white',   'text' => 'text-amber-900',   'num' => '1', 'icon' => '🌅'],
        'beribadah'     => ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'badge' => 'bg-emerald-600 text-white', 'text' => 'text-emerald-900', 'num' => '2', 'icon' => '🕌'],
        'berolahraga'   => ['bg' => 'bg-sky-50',     'border' => 'border-sky-200',     'badge' => 'bg-sky-600 text-white',     'text' => 'text-sky-900',     'num' => '3', 'icon' => '🏃'],
        'makan_sehat'   => ['bg' => 'bg-lime-50',    'border' => 'border-lime-200',    'badge' => 'bg-lime-600 text-white',    'text' => 'text-lime-900',    'num' => '4', 'icon' => '🥗'],
        'gemar_belajar' => ['bg' => 'bg-indigo-50',  'border' => 'border-indigo-200',  'badge' => 'bg-indigo-600 text-white',  'text' => 'text-indigo-900',  'num' => '5', 'icon' => '📚'],
        'bermasyarakat' => ['bg' => 'bg-rose-50',    'border' => 'border-rose-200',    'badge' => 'bg-rose-500 text-white',    'text' => 'text-rose-900',    'num' => '6', 'icon' => '🤝'],
        'tidur_cepat'   => ['bg' => 'bg-violet-50',  'border' => 'border-violet-200',  'badge' => 'bg-violet-600 text-white',  'text' => 'text-violet-900',  'num' => '7', 'icon' => '🌙'],
    ];
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Catat 7 KAIH Harian</h1>
        <p class="text-sm text-slate-600">Tanggal terpilih: <strong>{{ \App\Services\KaihReportService::formatDateId($selectedDate) }}</strong></p>
    </div>
    <a href="{{ route('siswa.dashboard') }}" class="text-sm font-medium text-slate-600 hover:underline">&larr; Kembali</a>
</div>

<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-sm text-emerald-900">
    <div class="font-bold">Petunjuk Pengisian</div>
    <ol class="mt-1.5 list-decimal space-y-0.5 pl-5 text-xs text-emerald-800 sm:text-sm">
        <li>Pilih tanggal pencatatan terlebih dahulu.</li>
        <li>Centang kebiasaan yang sudah kamu lakukan hari ini (1 kebiasaan = 1 poin).</li>
        <li>Isi jam, durasi, catatan singkat, atau foto bukti jika diperlukan (opsional).</li>
        <li>Tekan tombol <strong>Simpan Catatan 7 KAIH</strong> di bagian bawah.</li>
    </ol>
</div>

<form action="{{ route('siswa.log.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
    @csrf

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
        <label for="log_date" class="text-sm font-semibold text-slate-700">Tanggal Pencatatan</label>
        <input id="log_date" type="date" name="log_date" value="{{ $selectedDate }}"
               onchange="window.location='{{ url('/siswa/log') }}/' + this.value"
               class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @foreach($habits as $code => $habit)
            @php
                $log = $existingLogs->get($code);
                $theme = $cardThemes[$code] ?? ['bg' => 'bg-white', 'border' => 'border-slate-200', 'badge' => 'bg-slate-600 text-white', 'text' => 'text-slate-900', 'num' => '•'];
            @endphp
            <div class="rounded-xl border {{ $theme['border'] }} {{ $theme['bg'] }} p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <label class="flex cursor-pointer items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $theme['badge'] }}">
                            {{ $theme['num'] }}
                        </span>
                        <input type="checkbox" name="habits[{{ $code }}][is_completed]" value="1"
                               {{ old("habits.{$code}.is_completed", $log?->is_completed) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-sm font-bold {{ $theme['text'] }}">
                            <span class="mr-1" aria-hidden="true">{{ $theme['icon'] ?? '' }}</span>{{ $habit['label'] }}
                        </span>
                    </label>

                    @if($log?->photo_path)
                        <a href="{{ route('kaih.photo', $log) }}" target="_blank" class="text-xs font-semibold text-slate-700 underline">
                            Foto
                        </a>
                    @endif
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    @if($habit['needs_time'])
                        <input type="time" name="habits[{{ $code }}][time_value]"
                               value="{{ old("habits.{$code}.time_value", $log?->time_value) }}"
                               class="rounded-lg border border-white/80 bg-white/90 px-2.5 py-1.5 text-xs text-slate-800">
                    @endif

                    @if($habit['needs_duration'])
                        <input type="number" min="0" max="1440" name="habits[{{ $code }}][duration_minutes]"
                               value="{{ old("habits.{$code}.duration_minutes", $log?->duration_minutes) }}"
                               placeholder="Menit"
                               class="rounded-lg border border-white/80 bg-white/90 px-2.5 py-1.5 text-xs text-slate-800">
                    @endif

                    <input type="text" name="habits[{{ $code }}][notes]"
                           value="{{ old("habits.{$code}.notes", $log?->notes) }}"
                           placeholder="Catatan singkat..."
                           class="{{ ($habit['needs_time'] || $habit['needs_duration']) ? 'col-span-1' : 'col-span-2' }} rounded-lg border border-white/80 bg-white/90 px-2.5 py-1.5 text-xs text-slate-800">

                    <div class="col-span-2">
                        {{-- Input utama yang dikirim bersama form --}}
                        <input id="photo-{{ $code }}" type="file" accept="image/*" name="habits[{{ $code }}][photo]"
                               class="sr-only" onchange="compressKaihPhoto(this, '{{ $code }}')">
                        {{-- Input khusus kamera HP/tablet (hasil kompresi dipindah ke input utama) --}}
                        <input id="camera-{{ $code }}" type="file" accept="image/*" capture="environment"
                               class="sr-only" onchange="compressKaihPhoto(this, '{{ $code }}', 'photo-{{ $code }}')">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="camera-{{ $code }}"
                                   class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-700">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                                    <path fill-rule="evenodd" d="M1 8a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.664-.89l.812-1.22A2 2 0 0 1 8.07 3h3.86a2 2 0 0 1 1.664.89l.812 1.22A2 2 0 0 0 16.07 6H17a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8Zm13.5 3a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM10 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd" />
                                </svg>
                                <span>Ambil Foto</span>
                            </label>
                            <label for="photo-{{ $code }}"
                                   class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                                <span>Pilih File Foto</span>
                            </label>
                            <span id="photo-status-{{ $code }}" class="truncate text-[11px] text-slate-500">
                                {{ $log?->photo_path ? 'Foto tersimpan (pilih lagi untuk ganti)' : 'Otomatis dikompres ringan' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="pt-1 text-right">
        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-6 py-3 text-sm font-semibold text-white shadow hover:bg-emerald-800 sm:w-auto">
            Simpan Catatan 7 KAIH
        </button>
    </div>
</form>

<script>
    function compressKaihPhoto(sourceInput, code, targetInputId) {
        const statusEl = document.getElementById('photo-status-' + code);
        const targetInput = targetInputId ? document.getElementById(targetInputId) : sourceInput;
        const file = sourceInput.files && sourceInput.files[0];
        if (!file) {
            if (statusEl) statusEl.textContent = 'Belum ada foto dipilih';
            return;
        }

        if (statusEl) statusEl.textContent = 'Mengompres foto...';

        const reader = new FileReader();
        reader.onload = function (event) {
            const img = new Image();
            img.onload = function () {
                const maxDim = 640;
                let width = img.width;
                let height = img.height;

                if (width > maxDim || height > maxDim) {
                    if (width > height) {
                        height = Math.round((height * maxDim) / width);
                        width = maxDim;
                    } else {
                        width = Math.round((width * maxDim) / height);
                        height = maxDim;
                    }
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob(function (blob) {
                    if (!blob) {
                        if (statusEl) statusEl.textContent = file.name;
                        return;
                    }

                    const baseName = file.name.replace(/\.[^/.]+$/, '');
                    const compressedFile = new File([blob], baseName + '.jpg', {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });

                    try {
                        const dt = new DataTransfer();
                        dt.items.add(compressedFile);
                        targetInput.files = dt.files;
                    } catch (e) {
                        // Browser lama: tetap gunakan file asli
                    }

                    const kb = Math.max(1, Math.round(compressedFile.size / 1024));
                    if (statusEl) {
                        statusEl.textContent = 'Siap diunggah (' + kb + ' KB, ringan)';
                    }
                }, 'image/jpeg', 0.45);
            };
            img.onerror = function () {
                if (statusEl) statusEl.textContent = 'Gagal membaca file gambar';
            };
            img.src = event.target.result;
        };
        reader.readAsDataURL(file);
    }
</script>
@endsection
