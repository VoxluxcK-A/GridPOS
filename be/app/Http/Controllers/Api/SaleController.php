<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return SaleResource::collection(
            $this->queryRiwayat($request)->paginate(10)->withQueryString()
        );
    }

    /**
     * Download the filtered sales history as CSV.
     */
    public function ekspor(Request $request)
    {
        $penjualan = $this->queryRiwayat($request)->get();
        $namaBerkas = 'riwayat-penjualan-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($penjualan) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['Kode', 'Tanggal', 'Kasir', 'Item', 'Total', 'Dibayar', 'Kembalian', 'Catatan'], ',', '"', '');

            foreach ($penjualan as $sale) {
                fputcsv($keluaran, [
                    $this->selCsv($sale->invoice_code),
                    $sale->created_at->format('Y-m-d H:i'),
                    $this->selCsv($sale->user?->name ?? '-'),
                    $this->selCsv($sale->items->map(fn ($item) => "{$item->quantity}x {$item->product_name}")->implode('; ')),
                    $sale->total,
                    $sale->paid,
                    $sale->change_amount,
                    $this->selCsv($sale->note),
                ], ',', '"', '');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSaleRequest $request)
    {
        $sale = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $baris = [];
            $total = 0;

            foreach ($data['items'] as $item) {
                $product = Product::query()->lockForUpdate()->find($item['product_id']);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada menu yang sedang tidak dijual.',
                    ]);
                }

                if ($product->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->product_name} tinggal {$product->quantity}.",
                    ]);
                }

                $subtotal = $product->price * $item['quantity'];
                $total += $subtotal;

                $product->decrement('quantity', $item['quantity']);

                $baris[] = [
                    'product_id'   => $product->id,
                    'product_name' => $product->product_name,
                    'price'        => $product->price,
                    'quantity'     => $item['quantity'],
                    'subtotal'     => $subtotal,
                ];
            }

            if ($data['paid'] < $total) {
                throw ValidationException::withMessages([
                    'paid' => 'Uang yang diterima masih kurang dari total.',
                ]);
            }

            $sale = Sale::create([
                'invoice_code'  => $this->buatKodeStruk(),
                'user_id'       => $request->user()->id,
                'total'         => $total,
                'paid'          => $data['paid'],
                'change_amount' => $data['paid'] - $total,
                'note'          => $data['note'] ?? null,
            ]);

            $sale->items()->createMany($baris);

            return $sale->load(['items', 'user']);
        });

        return (new SaleResource($sale))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Sale $sale)
    {
        $sale->load(['items', 'user']);

        return new SaleResource($sale);
    }

    //Ringkasan penjualan hari ini
    public function ringkasan()
    {
        $hariIni = Sale::query()->whereDate('created_at', today());
        $totalTransaksi = (clone $hariIni)->count();
        $omzet = (int) (clone $hariIni)->sum('total');

        $itemTerjual = (int) SaleItem::query()
            ->whereHas('sale', fn ($sale) => $sale->whereDate('created_at', today()))
            ->sum('quantity');

        $menipis = Product::query()
            ->where('is_active', true)
            ->where('quantity', '<=', 5)
            ->orderBy('quantity')
            ->get(['id', 'product_name', 'quantity']);

        $tren = collect(range(6, 0))->map(function (int $mundur) {
            $tanggal = today()->subDays($mundur);
            $penjualan = Sale::query()->whereDate('created_at', $tanggal);

            return [
                'tanggal'   => $tanggal->toDateString(),
                'label'     => $tanggal->translatedFormat('D'),
                'omzet'     => (int) (clone $penjualan)->sum('total'),
                'transaksi' => (clone $penjualan)->count(),
            ];
        })->values();

        return response()->json([
            'tanggal'         => now()->translatedFormat('l, d F Y'),
            'total_transaksi' => $totalTransaksi,
            'omzet'           => $omzet,
            'item_terjual'    => $itemTerjual,
            'rata_rata'       => $totalTransaksi > 0 ? (int) round($omzet / $totalTransaksi) : 0,
            'menu_aktif'      => Product::query()->where('is_active', true)->count(),
            'stok_menipis'    => $menipis->map(fn ($menu) => [
                'id'       => $menu->id,
                'name'     => $menu->product_name,
                'quantity' => $menu->quantity,
            ])->values(),
            'tren'            => $tren,
        ]);
    }

    private function buatKodeStruk(): string
    {
        $urut = Sale::query()->whereDate('created_at', today())->lockForUpdate()->pluck('id')->count() + 1;

        return 'WG-'.now()->format('ymd').'-'.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    private function queryRiwayat(Request $request): Builder
    {
        $query = Sale::query()
            ->with(['items', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $cari = trim((string) $request->query('cari', ''));
        if ($cari !== '') {
            $query->where(function ($builder) use ($cari) {
                $builder->whereLike('invoice_code', "%{$cari}%", caseSensitive: false)
                    ->orWhereLike('note', "%{$cari}%", caseSensitive: false)
                    ->orWhereHas('user', fn ($user) => $user->whereLike('name', "%{$cari}%", caseSensitive: false));
            });
        }

        $tanggal = trim((string) $request->query('tanggal', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $query->whereDate('created_at', $tanggal);
        }

        return $query;
    }

    private function selCsv(?string $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        return preg_match('/^[=+\-@]/', $teks) ? "'".$teks : $teks;
    }
}
