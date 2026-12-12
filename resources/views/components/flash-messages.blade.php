@if (session('sukses'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start gap-2.5">
        <span class="mt-0.5 font-bold">&#10003;</span>
        <div>{{ session('sukses') }}</div>
    </div>
@endif

@if (session('galat'))
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-start gap-2.5">
        <span class="mt-0.5 font-bold">!</span>
        <div>{{ session('galat') }}</div>
    </div>
@endif

@if (session('info'))
    <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 flex items-start gap-2.5">
        <span class="mt-0.5 font-bold">i</span>
        <div>{{ session('info') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <div class="font-semibold mb-1">Periksa kembali data yang Anda masukkan:</div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
